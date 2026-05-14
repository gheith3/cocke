<?php

namespace App\Models;

use App\Enums\EmployeeStatus;
use App\Enums\Role;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'user_id', 'name', 'role', 'department',
        'skills', 'status', 'email',
    ];

    protected function casts(): array
    {
        return [
            'role'       => Role::class,
            'status'     => EmployeeStatus::class,
            'skills'     => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function timeLogs(): HasMany
    {
        return $this->hasMany(TimeLog::class, 'role', 'role');
    }

    public function scopeActive($query)
    {
        return $query->where('status', EmployeeStatus::Active->value);
    }

    public function scopeByDepartment($query, string $department)
    {
        return $query->where('department', $department);
    }
}
