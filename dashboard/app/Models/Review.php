<?php

namespace App\Models;

use App\Enums\ReviewType;
use App\Enums\ReviewVerdict;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'task_id', 'reviewer_role', 'review_type', 'verdict', 'feedback',
        'checklist', 'severity', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'review_type' => ReviewType::class,
            'verdict'     => ReviewVerdict::class,
            'checklist'   => 'array',
            'reviewed_at' => 'datetime',
            'created_at'  => 'datetime',
            'updated_at'  => 'datetime',
        ];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function scopeApproved($query)
    {
        return $query->where('verdict', ReviewVerdict::Approved->value);
    }

    public function scopeRejected($query)
    {
        return $query->where('verdict', ReviewVerdict::Rejected->value);
    }
}
