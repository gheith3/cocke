<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QdrantMemoryQueue extends Model
{
    protected $table = 'qdrant_memory_queue';

    public $timestamps = false;

    protected $fillable = ['created_at', 'content', 'metadata', 'processed_at', 'error'];

    protected function casts(): array
    {
        return [
            'metadata'     => 'array',
            'created_at'   => 'datetime',
            'processed_at' => 'datetime',
        ];
    }

    public function scopeUnprocessed($query)
    {
        return $query->whereNull('processed_at');
    }
}
