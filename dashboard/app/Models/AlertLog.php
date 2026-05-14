<?php

namespace App\Models;

use App\Enums\AlertSeverity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AlertLog extends Model
{
    use HasFactory;

    protected $table = 'alerts_log';

    protected $fillable = [
        'raised_at', 'severity', 'source', 'message', 'payload', 'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'severity'     => AlertSeverity::class,
            'payload'      => 'array',
            'raised_at'    => 'datetime',
            'resolved_at'  => 'datetime',
        ];
    }

    public function scopeUnresolved($query)
    {
        return $query->whereNull('resolved_at');
    }

    public function scopeBySeverity($query, AlertSeverity $severity)
    {
        return $query->where('severity', $severity->value);
    }

    public function resolve(): void
    {
        $this->update(['resolved_at' => now()]);
    }
}
