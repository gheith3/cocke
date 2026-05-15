<?php

namespace App\Models;

use App\Enums\Priority;
use App\Enums\TaskStatus;
use App\Enums\TaskType;
use App\Observers\TaskObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[ObservedBy(TaskObserver::class)]
class Task extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'project_id', 'title', 'description', 'summary', 'deliverables', 'links',
        'blockers', 'branch', 'pr_url', 'commit_sha',
        'type', 'owner_role', 'status', 'priority', 'deadline',
        'estimated_hours', 'actual_hours', 'parent_task_id', 'update_id',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'status'          => TaskStatus::class,
            'priority'        => Priority::class,
            'type'            => TaskType::class,
            'deadline'        => 'datetime',
            'completed_at'    => 'datetime',
            'estimated_hours' => 'decimal:2',
            'actual_hours'    => 'decimal:2',
            'deliverables'    => 'array',
            'links'           => 'array',
            'created_at'      => 'datetime',
            'updated_at'      => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function parentTask(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'parent_task_id');
    }

    public function subTasks(): HasMany
    {
        return $this->hasMany(Task::class, 'parent_task_id');
    }

    public function projectUpdate(): BelongsTo
    {
        return $this->belongsTo(ProjectUpdate::class, 'update_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(TaskEvent::class);
    }

    public function handoffs(): HasMany
    {
        return $this->hasMany(Handoff::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function decisions(): HasMany
    {
        return $this->hasMany(Decision::class);
    }

    public function timeLogs(): HasMany
    {
        return $this->hasMany(TimeLog::class);
    }

    public function scopeOpen($query)
    {
        return $query->whereIn('status', [TaskStatus::Todo, TaskStatus::InProgress, TaskStatus::Blocked, TaskStatus::Review]);
    }

    public function scopeBlocked($query)
    {
        return $query->where('status', TaskStatus::Blocked->value);
    }

    public function scopeByRole($query, string $role)
    {
        return $query->where('owner_role', $role);
    }

    public function scopeBugs($query)
    {
        return $query->where('type', TaskType::Bug->value);
    }
}
