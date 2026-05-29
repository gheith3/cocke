<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Skill extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'skills';

    protected $fillable = [
        'slug',
        'name',
        'role',
        'stack_id',
        'category',
        'when_to_use',
        'description',
        'instructions',
        'checklist',
        'examples',
        'priority',
        'is_active',
        'version',
        'tags',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'tags'      => 'array',
            'metadata'  => 'array',
            'is_active' => 'boolean',
            'priority'  => 'integer',
            'version'   => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Skill $skill) {
            if (empty($skill->slug)) {
                $skill->slug = static::generateUniqueSlug($skill->name);
            }
        });
    }

    public static function generateUniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'skill';
        $slug = $base;
        $i = 2;
        while (static::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }
        return $slug;
    }

    public function stack(): BelongsTo
    {
        return $this->belongsTo(Stack::class);
    }

    public function outcomes(): HasMany
    {
        return $this->hasMany(SkillOutcome::class);
    }

    public function usages(): HasMany
    {
        return $this->hasMany(SkillUsage::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Skills matching a role. role=NULL on the row means "any role".
     */
    public function scopeForRole(Builder $query, ?string $role): Builder
    {
        if ($role === null) {
            return $query;
        }
        return $query->where(function (Builder $q) use ($role) {
            $q->whereNull('role')->orWhere('role', $role);
        });
    }

    /**
     * Skills matching any of the given stack IDs. stack_id=NULL means "any stack".
     */
    public function scopeForStacks(Builder $query, array $stackIds): Builder
    {
        if (empty($stackIds)) {
            return $query->whereNull('stack_id');
        }
        return $query->where(function (Builder $q) use ($stackIds) {
            $q->whereNull('stack_id')->orWhereIn('stack_id', $stackIds);
        });
    }

    /**
     * Win rate from skill_outcomes (null = no data yet).
     */
    public function getQualityScoreAttribute(): ?float
    {
        $total = $this->outcomes()->count();
        if ($total === 0) return null;
        $wins = $this->outcomes()->where('success', true)->count();
        return round($wins / $total, 2);
    }

    public function getRoleEnumAttribute(): ?Role
    {
        return $this->role ? Role::tryFromName($this->role) : null;
    }
}
