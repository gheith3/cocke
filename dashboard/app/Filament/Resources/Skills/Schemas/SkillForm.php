<?php

namespace App\Filament\Resources\Skills\Schemas;

use App\Enums\Role;
use App\Enums\SkillCategory;
use App\Models\Stack;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SkillForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Identity')
                    ->description('How this skill is named, who uses it, and where it applies.')
                    ->icon('heroicon-o-identification')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(200)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                if (! $get('slug') || $get('slug') === '') {
                                    $set('slug', \Illuminate\Support\Str::slug($state));
                                }
                            }),
                        TextInput::make('slug')
                            ->required()
                            ->maxLength(160)
                            ->unique(ignoreRecord: true)
                            ->helperText('Stable identifier — used in agent prompts.'),
                        Select::make('role')
                            ->label('Role (leave blank for any role)')
                            ->options(Role::options())
                            ->searchable()
                            ->nullable()
                            ->helperText('Which agent role applies this skill. Leave blank for universal.'),
                        Select::make('stack_id')
                            ->label('Stack (leave blank for any stack)')
                            ->options(fn () => Stack::query()->orderBy('name')->pluck('name', 'id'))
                            ->searchable()
                            ->nullable()
                            ->helperText('Scope to a specific stack template. Blank = applies to every project.'),
                        Select::make('category')
                            ->required()
                            ->options(SkillCategory::class),
                        TextInput::make('priority')
                            ->numeric()
                            ->default(50)
                            ->minValue(0)
                            ->maxValue(100)
                            ->helperText('0..100. Higher priority skills surface first in the agent prompt.'),
                        Toggle::make('is_active')
                            ->default(true)
                            ->helperText('Inactive skills are excluded from prompts.'),
                        TextInput::make('version')
                            ->numeric()
                            ->default(1)
                            ->helperText('Bump when you materially rewrite the instructions.'),
                    ]),

                Section::make('When to use')
                    ->description('Shown as a one-liner in the agent prompt index.')
                    ->icon('heroicon-o-light-bulb')
                    ->schema([
                        Textarea::make('when_to_use')
                            ->rows(2)
                            ->columnSpanFull()
                            ->placeholder('When the project needs a new business entity. This is the canonical "add a domain" recipe.'),
                        Textarea::make('description')
                            ->rows(3)
                            ->columnSpanFull()
                            ->placeholder('Optional — longer pitch shown to the agent before the instructions block.'),
                    ]),

                Section::make('Instructions (the recipe)')
                    ->description('Markdown — numbered steps the agent will follow literally.')
                    ->icon('heroicon-o-list-bullet')
                    ->schema([
                        Textarea::make('instructions')
                            ->rows(14)
                            ->columnSpanFull()
                            ->helperText('Use numbered steps. Reference exact commands, file paths, and conventions.'),
                    ]),

                Section::make('Checklist (verify before completing)')
                    ->description('Markdown checklist the agent ticks before calling complete-task-tool.')
                    ->icon('heroicon-o-check-circle')
                    ->collapsible()
                    ->schema([
                        Textarea::make('checklist')
                            ->rows(8)
                            ->columnSpanFull()
                            ->placeholder("- [ ] Migration uses UUIDs\n- [ ] Model has HasUuids, fillable, casts\n- [ ] Feature test green"),
                    ]),

                Section::make('Examples (optional)')
                    ->icon('heroicon-o-code-bracket')
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        Textarea::make('examples')
                            ->rows(10)
                            ->columnSpanFull()
                            ->placeholder('Markdown code snippets, links to reference implementations, etc.'),
                    ]),

                Section::make('Tags')
                    ->icon('heroicon-o-tag')
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        TagsInput::make('tags')
                            ->columnSpanFull()
                            ->placeholder('e.g. filament, resource, admin')
                            ->helperText('Free-form tags. Used for search and future skill recommendations.'),
                    ]),
            ]);
    }
}
