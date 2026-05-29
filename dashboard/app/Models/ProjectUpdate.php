<?php

namespace App\Models;

use App\Enums\Priority;
use App\Enums\ProjectUpdateKind;
use App\Enums\ProjectUpdateStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProjectUpdate extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $table = 'project_updates';

    protected $fillable = [
        'project_id', 'title', 'description', 'kind', 'priority', 'status',
        'suggested_role', 'requested_by', 'attachments', 'metadata',
        'resolution_notes', 'converted_at', 'completed_at', 'deferred_at',
    ];

    protected function casts(): array
    {
        return [
            'kind'             => ProjectUpdateKind::class,
            'priority'         => Priority::class,
            'status'           => ProjectUpdateStatus::class,
            'attachments'      => 'array',
            'metadata'         => 'array',
            'converted_at'     => 'datetime',
            'completed_at'     => 'datetime',
            'deferred_at'      => 'datetime',
            'created_at'       => 'datetime',
            'updated_at'       => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'update_id');
    }

    public function scopePending($query)
    {
        return $query->whereIn('status', ProjectUpdateStatus::openValues());
    }

    public function scopeByProject($query, string $projectId)
    {
        return $query->where('project_id', $projectId);
    }

    public function scopeByKind($query, ProjectUpdateKind $kind)
    {
        return $query->where('kind', $kind->value);
    }

    /**
     * Auto-fill suggested_role from kind if not provided.
     */
    protected static function booted(): void
    {
        static::creating(function (self $update) {
            if (empty($update->suggested_role) && $update->kind) {
                $update->suggested_role = $update->kind->suggestedRole();
            }
        });
    }
}
