<?php

namespace App\Filament\Resources\Projects\Schemas;

use App\Enums\Priority;
use App\Enums\ProjectType;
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
                    ->icon('heroicon-o-cpu-chip')
                    ->collapsible()
                    ->schema([
                        TagsInput::make('tech_stack')
                            ->placeholder('e.g. Next.js, Laravel, PostgreSQL')
                            ->columnSpanFull(),
                        Textarea::make('description')
                            ->label('Technical Description / Notes')
                            ->rows(3)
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
