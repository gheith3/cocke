<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimeLog extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'task_id', 'project_id', 'role', 'hours', 'notes', 'logged_at',
    ];

    protected function casts(): array
    {
        return [
            'hours'     => 'decimal:2',
            'logged_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function scopeByRole($query, string $role)
    {
        return $query->where('role', $role);
    }
}
