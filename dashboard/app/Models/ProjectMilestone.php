<?php

namespace App\Models;

use App\Enums\MilestoneStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProjectMilestone extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $table = 'project_milestones';

    protected $fillable = [
        'project_id', 'name', 'description', 'summary', 'owner_role',
        'task_ids', 'acceptance_criteria',
        'target_date', 'completed_at', 'status',
    ];

    protected function casts(): array
    {
        return [
            'status'              => MilestoneStatus::class,
            'target_date'         => 'date',
            'completed_at'        => 'datetime',
            'task_ids'            => 'array',
            'acceptance_criteria' => 'array',
            'created_at'          => 'datetime',
            'updated_at'          => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function scopePending($query)
    {
        return $query->whereIn('status', [MilestoneStatus::Pending->value, MilestoneStatus::InProgress->value]);
    }
}
