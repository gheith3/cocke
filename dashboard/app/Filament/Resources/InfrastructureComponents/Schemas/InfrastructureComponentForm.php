<?php

namespace App\Filament\Resources\InfrastructureComponents\Schemas;

use App\Enums\InfrastructureCategory;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class InfrastructureComponentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Component Identity')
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
                            ->maxLength(120)
                            ->unique(ignoreRecord: true),
                        Select::make('category')
                            ->required()
                            ->options(InfrastructureCategory::class),
                        TextInput::make('version')
                            ->placeholder('16, 7, latest'),
                        Toggle::make('is_active')->default(true),
                    ]),

                Section::make('Docker')
                    ->icon('heroicon-o-cube')
                    ->columns(1)
                    ->schema([
                        TextInput::make('docker_image')
                            ->placeholder('postgres:16-alpine')
                            ->helperText('Full Docker image reference including tag')
                            ->columnSpanFull(),
                    ]),

                Section::make('Description')
                    ->collapsible()
                    ->schema([
                        Textarea::make('description')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),

                Section::make('Ports')
                    ->icon('heroicon-o-signal')
                    ->collapsible()
                    ->schema([
                        Repeater::make('default_ports')
                            ->schema([
                                TextInput::make('name')->required()->placeholder('db, web, console'),
                                TextInput::make('port')->required()->numeric()->placeholder('5432'),
                            ])
                            ->columns(2)
                            ->defaultItems(0)
                            ->itemLabel(fn (array $state): ?string => isset($state['name'], $state['port']) ? "{$state['name']}: {$state['port']}" : null)
                            ->columnSpanFull(),
                    ]),

                Section::make('Environment Variables')
                    ->icon('heroicon-o-variable')
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        Repeater::make('default_env_vars')
                            ->schema([
                                TextInput::make('name')->required(),
                                TextInput::make('default'),
                                Toggle::make('required')->default(true)->inline(false),
                                TextInput::make('description'),
                            ])
                            ->columns(4)
                            ->defaultItems(0)
                            ->itemLabel(fn (array $state): ?string => $state['name'] ?? null)
                            ->columnSpanFull(),
                    ]),

                Section::make('Volumes')
                    ->icon('heroicon-o-archive-box')
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        TagsInput::make('default_volumes')
                            ->placeholder('e.g. pgdata:/var/lib/postgresql/data')
                            ->helperText('Docker volume bind specs')
                            ->columnSpanFull(),
                    ]),

                Section::make('Compose Template')
                    ->description('Docker Compose service definition (JSON object).')
                    ->icon('heroicon-o-document-text')
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        TextInput::make('compose_template.service_name')
                            ->label('Service name')
                            ->placeholder('postgres'),
                        TextInput::make('instructions_file')
                            ->label('Instructions File')
                            ->placeholder('Templates/Postgres16.md'),
                    ]),

                Section::make('Display')
                    ->columns(2)
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        TextInput::make('icon')->placeholder('heroicon-o-circle-stack'),
                        TextInput::make('color')->placeholder('info'),
                    ]),
            ]);
    }
}
