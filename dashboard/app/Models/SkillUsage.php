<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SkillUsage extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'skill_usages';

    protected $fillable = [
        'skill_id',
        'project_id',
        'task_id',
        'role',
        'action',
        'context',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'context'     => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }
}
