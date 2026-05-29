<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectStack extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'project_stacks';

    protected $fillable = [
        'project_id',
        'stack_id',
        'component_role',
        'component_name',
        'repo_subpath',
        'overrides',
        'extra_dependencies',
        'order',
    ];

    protected function casts(): array
    {
        return [
            'overrides'          => 'array',
            'extra_dependencies' => 'array',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function stack(): BelongsTo
    {
        return $this->belongsTo(Stack::class);
    }
}
