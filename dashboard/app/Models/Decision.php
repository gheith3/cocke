<?php

namespace App\Models;

use App\Enums\DecisionStatus;
use App\Enums\Impact;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Decision extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'project_id', 'task_id', 'decision', 'rationale',
        'alternatives', 'decided_by_role', 'impact', 'tags', 'status', 'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'impact'     => Impact::class,
            'status'     => DecisionStatus::class,
            'tags'       => 'array',
            'decided_at' => 'datetime',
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
        return $query->where('status', DecisionStatus::Active->value);
    }

    public function scopeByRole($query, string $role)
    {
        return $query->where('decided_by_role', $role);
    }
}
