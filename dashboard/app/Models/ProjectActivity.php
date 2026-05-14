<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectActivity extends Model
{
    use HasFactory;

    protected $table = 'project_activity';

    public $timestamps = false;

    protected $fillable = [
        'project_id',
        'role',
        'event_type',
        'message',
        'payload',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'payload'    => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function scopeRecent($query, int $limit = 50)
    {
        return $query->orderBy('occurred_at', 'desc')->limit($limit);
    }
}
