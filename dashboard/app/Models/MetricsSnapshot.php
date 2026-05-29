<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MetricsSnapshot extends Model
{
    use HasFactory;

    protected $table = 'metrics_snapshots';

    protected $fillable = [
        'captured_at', 'source', 'metric', 'value', 'value_text', 'payload',
    ];

    protected function casts(): array
    {
        return [
            'value'       => 'decimal:4',
            'payload'     => 'array',
            'captured_at' => 'datetime',
        ];
    }

    public function scopeByMetric($query, string $metric)
    {
        return $query->where('metric', $metric);
    }

    public function scopeRecent($query, int $hours = 24)
    {
        return $query->where('captured_at', '>=', now()->subHours($hours));
    }
}
