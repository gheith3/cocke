<?php

namespace App\Models;

use App\Enums\HandoffStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Handoff extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'task_id', 'from_role', 'to_role', 'context',
        'expected_deliverable', 'acceptance_criteria', 'status', 'accepted_at',
    ];

    protected function casts(): array
    {
        return [
            'status'     => HandoffStatus::class,
            'accepted_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function scopePending($query)
    {
        return $query->where('status', HandoffStatus::Pending->value);
    }
}
