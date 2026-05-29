<?php

namespace App\Models;

use App\Enums\TaskEventType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaskEvent extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'task_events';

    protected $fillable = [
        'task_id', 'event_type', 'actor_role', 'payload', 'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'event_type'  => TaskEventType::class,
            'payload'     => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function scopeForTask($query, string $taskId)
    {
        return $query->where('task_id', $taskId);
    }
}
