<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TemplateIndex extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $table = 'templates_index';

    protected $fillable = [
        'name', 'type', 'file_path', 'description', 'tags', 'usage_count', 'last_used_at',
    ];

    protected function casts(): array
    {
        return [
            'tags'       => 'array',
            'usage_count' => 'integer',
            'last_used_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function scopeByType($query, string $type)
    {
        return $query->where('type', $type);
    }
}
