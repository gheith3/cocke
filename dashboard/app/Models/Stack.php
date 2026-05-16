<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Stack extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'stacks';

    protected $fillable = [
        'slug',
        'name',
        'category',
        'description',
        'language',
        'framework',
        'package_manager',
        'instructions_file',
        'template_repo_url',
        'template_repo_branch',
        'template_repo_subpath',
        'default_dependencies',
        'default_env_vars',
        'default_ports',
        'dockerfile_template',
        'ci_template',
        'metadata',
        'is_active',
        'icon',
        'color',
    ];

    protected function casts(): array
    {
        return [
            'default_dependencies' => 'array',
            'default_env_vars'     => 'array',
            'default_ports'        => 'array',
            'dockerfile_template'  => 'array',
            'ci_template'          => 'array',
            'metadata'             => 'array',
            'is_active'            => 'boolean',
        ];
    }

    public function projectStacks(): HasMany
    {
        return $this->hasMany(ProjectStack::class);
    }

    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'project_stacks')
            ->withPivot('component_role', 'component_name', 'repo_subpath', 'overrides', 'extra_dependencies', 'order')
            ->withTimestamps();
    }
}
