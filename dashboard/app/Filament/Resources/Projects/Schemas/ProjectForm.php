<?php

namespace App\Filament\Resources\Projects\Schemas;

use App\Enums\Priority;
use App\Enums\ProjectType;
use App\Enums\StackCategory;
use App\Models\InfrastructureComponent;
use App\Models\Stack;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProjectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
        ->columns(1)
            ->components([
                Section::make('Project Basics')
                    ->description('Identify the project, the client, and overall posture.')
                    ->icon('heroicon-o-identification')
                    ->columns(2)
                    ->schema([
                        Select::make('client_id')
                            ->label('Client')
                            ->relationship('client', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true),
                        TextInput::make('slug')
                            ->helperText('Auto-generated from name. Editable. URL-safe.')
                            ->maxLength(120)
                            ->unique(ignoreRecord: true)
                            ->dehydrated(),
                        Select::make('type')
                            ->label('Project Type(s)')
                            ->multiple()
                            ->options(ProjectType::class)
                            ->required()
                            ->helperText('Pick one or more — e.g. a SaaS may be both web_app and mobile_app.'),
                        Select::make('priority')
                            ->options(Priority::class)
                            ->default('normal')
                            ->required(),
                    ]),

                Section::make('Vision & Overview')
                    ->description('The "why" of the project. Agents read this first.')
                    ->icon('heroicon-o-light-bulb')
                    ->collapsible()
                    ->schema([
                        Textarea::make('overview')
                            ->label('Project Overview')
                            ->rows(4)
                            ->helperText('A rich pitch: what is this product, who is it for, and what makes it special?')
                            ->columnSpanFull(),
                        Textarea::make('vision')
                            ->label('Long-term Vision')
                            ->rows(3)
                            ->columnSpanFull(),
                        Textarea::make('target_audience')
                            ->label('Target Audience')
                            ->rows(2)
                            ->columnSpanFull(),
                        TagsInput::make('goals')
                            ->label('Goals')
                            ->placeholder('Add a goal and press Enter')
                            ->columnSpanFull(),
                        TagsInput::make('success_criteria')
                            ->label('Success Criteria')
                            ->placeholder('e.g. "Onboarding < 60s"')
                            ->columnSpanFull(),
                        TagsInput::make('constraints')
                            ->label('Constraints')
                            ->placeholder('Compliance, languages, regions, deadlines, etc.')
                            ->columnSpanFull(),
                    ]),

                Section::make('Schedule & Budget')
                    ->icon('heroicon-o-calendar')
                    ->columns(3)
                    ->collapsible()
                    ->schema([
                        TextInput::make('budget')
                            ->numeric()
                            ->prefix('$'),
                        DatePicker::make('start_date'),
                        DatePicker::make('deadline'),
                    ]),

                Section::make('Tech Stack')
                    ->description('Pick the stacks that make up this product. Each stack becomes a scaffolded component (API, dashboard, mobile app, etc.).')
                    ->icon('heroicon-o-cpu-chip')
                    ->collapsible()
                    ->schema([
                        Repeater::make('projectStacks')
                            ->label('Product Components')
                            ->relationship('projectStacks')
                            ->schema([
                                Select::make('stack_id')
                                    ->label('Stack')
                                    ->relationship(
                                        'stack',
                                        'name',
                                        fn ($query) => $query->where('is_active', true)->orderBy('category')->orderBy('name')
                                    )
                                    ->getOptionLabelFromRecordUsing(fn (Stack $r) => "{$r->name} ({$r->category})")
                                    ->searchable()
                                    ->preload()
                                    ->required()
                                    ->live(),
                                TextInput::make('component_name')
                                    ->label('Component Name')
                                    ->placeholder('e.g. Admin Dashboard, Driver App')
                                    ->required()
                                    ->helperText('Friendly name shown in dashboards'),
                                Select::make('component_role')
                                    ->label('Component Role')
                                    ->options([
                                        'primary_api'         => 'Primary API',
                                        'admin_dashboard'     => 'Admin Dashboard',
                                        'api_with_dashboard'  => 'API + Admin Dashboard',
                                        'web_site'            => 'Web Site',
                                        'mobile_app_customer' => 'Mobile App (Customer)',
                                        'mobile_app_driver'   => 'Mobile App (Driver / Vendor)',
                                        'mobile_app_admin'    => 'Mobile App (Admin)',
                                        'desktop_app'         => 'Desktop App',
                                        'cli_tool'            => 'CLI Tool',
                                        'shared_library'      => 'Shared Library',
                                    ])
                                    ->required()
                                    ->helperText('Determines folder naming and routing for agents'),
                                TextInput::make('repo_subpath')
                                    ->label('Repo Subpath')
                                    ->placeholder('apps/dashboard (optional, for monorepos)')
                                    ->helperText('Leave empty for single-repo projects'),
                                TagsInput::make('extra_dependencies')
                                    ->label('Extra Dependencies')
                                    ->placeholder('Add packages beyond the stack defaults')
                                    ->columnSpanFull(),
                            ])
                            ->columns(2)
                            ->defaultItems(0)
                            ->reorderable()
                            ->collapsible()
                            ->itemLabel(function (array $state): ?string {
                                if (! isset($state['stack_id'])) {
                                    return null;
                                }
                                $stack = Stack::find($state['stack_id']);
                                $label = $state['component_name'] ?? null;
                                if ($stack) {
                                    return $label ? "{$label} — {$stack->name}" : $stack->name;
                                }
                                return $label;
                            })
                            ->addActionLabel('+ Add Component')
                            ->columnSpanFull(),

                        Textarea::make('description')
                            ->label('Technical Notes')
                            ->rows(3)
                            ->helperText('Anything special about how these pieces fit together.')
                            ->columnSpanFull(),
                    ]),

                Section::make('Infrastructure')
                    ->description('Databases, caches, storage, queues, search, mail. Auto-provisioned in docker-compose.')
                    ->icon('heroicon-o-cog-6-tooth')
                    ->collapsible()
                    ->schema([
                        Repeater::make('projectInfrastructure')
                            ->label('Infrastructure Components')
                            ->relationship('projectInfrastructure')
                            ->schema([
                                Select::make('infrastructure_component_id')
                                    ->label('Component')
                                    ->relationship(
                                        'infrastructureComponent',
                                        'name',
                                        fn ($query) => $query->where('is_active', true)->orderBy('category')->orderBy('name')
                                    )
                                    ->getOptionLabelFromRecordUsing(fn (InfrastructureComponent $r) => "{$r->name} ({$r->category})")
                                    ->searchable()
                                    ->preload()
                                    ->required(),
                                TextInput::make('alias')
                                    ->label('Alias')
                                    ->placeholder('main_db, cache_layer')
                                    ->helperText('Optional friendly identifier'),
                                \Filament\Forms\Components\Toggle::make('is_managed')
                                    ->label('Self-hosted (Docker)')
                                    ->default(true)
                                    ->helperText('Turn OFF if using a cloud provider (Neon, Upstash, RDS)')
                                    ->live(),
                                TextInput::make('external_provider')
                                    ->label('External Provider')
                                    ->placeholder('Neon, Upstash, AWS RDS')
                                    ->visible(fn ($get) => ! $get('is_managed')),
                            ])
                            ->columns(2)
                            ->defaultItems(0)
                            ->reorderable()
                            ->collapsible()
                            ->itemLabel(function (array $state): ?string {
                                if (! isset($state['infrastructure_component_id'])) {
                                    return null;
                                }
                                $comp = InfrastructureComponent::find($state['infrastructure_component_id']);
                                $alias = $state['alias'] ?? null;
                                if ($comp) {
                                    return $alias ? "{$alias} ({$comp->name})" : $comp->name;
                                }
                                return $alias;
                            })
                            ->addActionLabel('+ Add Infrastructure')
                            ->columnSpanFull(),
                    ]),

                Section::make('Design Brief')
                    ->description('Visual direction, mood, references.')
                    ->icon('heroicon-o-paint-brush')
                    ->collapsible()
                    ->schema([
                        Textarea::make('design_overview')
                            ->label('Design Direction')
                            ->rows(4)
                            ->helperText('Tone, mood, brand vibe, typography preferences, color hints.')
                            ->columnSpanFull(),
                        FileUpload::make('design_screenshots')
                            ->label('Design Screenshots / References')
                            ->multiple()
                            ->image()
                            ->reorderable()
                            ->disk('minio')
                            ->directory(fn ($get) => 'projects/' . ($get('slug') ?: 'unsorted') . '/design')
                            ->visibility('public')
                            ->openable()
                            ->downloadable()
                            ->panelLayout('grid')
                            ->columnSpanFull(),
                    ]),

                Section::make('References & Inspiration')
                    ->icon('heroicon-o-link')
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        Repeater::make('references')
                            ->label('Reference Sites')
                            ->schema([
                                TextInput::make('label')->required(),
                                TextInput::make('url')->url()->required(),
                            ])
                            ->columns(2)
                            ->defaultItems(0)
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['label'] ?? null)
                            ->columnSpanFull(),
                        Repeater::make('inspiration_links')
                            ->label('Inspiration Links')
                            ->schema([
                                TextInput::make('label')->required(),
                                TextInput::make('url')->url()->required(),
                            ])
                            ->columns(2)
                            ->defaultItems(0)
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['label'] ?? null)
                            ->columnSpanFull(),
                        Repeater::make('docs_links')
                            ->label('Docs / Spec Links')
                            ->schema([
                                TextInput::make('label')->required(),
                                TextInput::make('url')->url()->required(),
                            ])
                            ->columns(2)
                            ->defaultItems(0)
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['label'] ?? null)
                            ->columnSpanFull(),
                    ]),

                Section::make('Acceptance Criteria')
                    ->icon('heroicon-o-clipboard-document-check')
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        TagsInput::make('acceptance_criteria')
                            ->label('Acceptance Criteria')
                            ->placeholder('Add criterion and press Enter')
                            ->columnSpanFull(),
                    ]),

                Section::make('Deployment URLs')
                    ->icon('heroicon-o-globe-alt')
                    ->columns(1)
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        TextInput::make('repo_url')->label('Repository URL')->url(),
                        TextInput::make('staging_url')->label('Staging URL')->url(),
                        TextInput::make('production_url')->label('Production URL')->url(),
                    ]),
            ]);
    }
}
