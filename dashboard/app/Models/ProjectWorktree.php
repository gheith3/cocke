<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectWorktree extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'project_worktrees';

    protected $fillable = [
        'project_id',
        'task_id',
        'owner_role',
        'branch_name',
        'base_branch',
        'absolute_path',
        'head_sha',
        'is_dirty',
        'is_active',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'is_dirty'  => 'boolean',
            'is_active' => 'boolean',
            'metadata'  => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
