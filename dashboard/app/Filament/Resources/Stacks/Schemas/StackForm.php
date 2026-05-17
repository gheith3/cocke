<?php

namespace App\Filament\Resources\Stacks\Schemas;

use App\Enums\StackCategory;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class StackForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Stack Identity')
                    ->description('How this stack is named and categorized.')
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
                            ->maxLength(120)
                            ->unique(ignoreRecord: true)
                            ->helperText('URL-safe identifier'),
                        Select::make('category')
                            ->required()
                            ->options(StackCategory::class),
                        Toggle::make('is_active')
                            ->default(true)
                            ->helperText('Inactive stacks are hidden from project creation'),
                    ]),

                Section::make('Template Repository')
                    ->description('GitHub repo agents will CLONE to scaffold this stack. Required — every stack must have a template repo.')
                    ->icon('heroicon-o-code-bracket-square')
                    ->columns(2)
                    ->schema([
                        TextInput::make('template_repo_url')
                            ->label('Template Repo URL')
                            ->required()
                            ->url()
                            ->placeholder('https://github.com/fahim-org/api-dashboard-laravel')
                            ->helperText('Public or private GitHub URL. Agents will git clone this repo.')
                            ->columnSpanFull(),
                        TextInput::make('template_repo_branch')
                            ->label('Branch')
                            ->default('main')
                            ->maxLength(100)
                            ->helperText('Branch to clone (usually main).'),
                        TextInput::make('template_repo_subpath')
                            ->label('Subpath (optional)')
                            ->placeholder('apps/api')
                            ->maxLength(200)
                            ->helperText('If template is in a subfolder of a monorepo.'),
                        TextInput::make('instructions_file')
                            ->label('Instructions File (inside the cloned repo)')
                            ->required()
                            ->maxLength(255)
                            ->default('use-instructions.md')
                            ->placeholder('use-instructions.md  or  docs/use-instructions.md')
                            ->helperText('REQUIRED. Path inside the template repo to the markdown file agents read. The scaffolder copies this file to docs/use-instructions.md in the project folder.')
                            ->columnSpanFull(),
                        TextInput::make('instructions_url')
                            ->label('Instructions URL (legacy, optional)')
                            ->url()
                            ->placeholder('https://raw.githubusercontent.com/.../use-instructions.md')
                            ->helperText('Optional. Kept for reference only — the scaffolder no longer fetches over HTTP, it reads the file from the cloned repo.')
                            ->columnSpanFull(),
                    ]),

                Section::make('Tech Details')
                    ->columns(2)
                    ->schema([
                        Select::make('language')
                            ->options([
                                'PHP' => 'PHP',
                                'TypeScript' => 'TypeScript',
                                'JavaScript' => 'JavaScript',
                                'Dart' => 'Dart',
                                'C#' => 'C#',
                                'Python' => 'Python',
                                'Kotlin' => 'Kotlin',
                                'Swift' => 'Swift',
                                'Go' => 'Go',
                                'Rust' => 'Rust',
                                'Java' => 'Java',
                                'Ruby' => 'Ruby',
                            ])
                            ->searchable(),
                        TextInput::make('framework')
                            ->placeholder('e.g. Laravel 11, Next.js 14')
                            ->maxLength(100),
                        Select::make('package_manager')
                            ->options([
                                'composer' => 'Composer (PHP)',
                                'npm' => 'npm (Node)',
                                'pnpm' => 'pnpm (Node)',
                                'yarn' => 'Yarn (Node)',
                                'pub' => 'pub (Dart)',
                                'dotnet' => 'dotnet CLI',
                                'pip' => 'pip (Python)',
                                'poetry' => 'Poetry (Python)',
                                'maven' => 'Maven (Java)',
                                'gradle' => 'Gradle (Java/Kotlin)',
                                'cargo' => 'Cargo (Rust)',
                                'go' => 'go (Go)',
                                'bundler' => 'Bundler (Ruby)',
                            ]),
                    ]),

                Section::make('Description')
                    ->collapsible()
                    ->schema([
                        Textarea::make('description')
                            ->rows(4)
                            ->columnSpanFull()
                            ->helperText('When and why to use this stack. Strengths and tradeoffs.'),
                    ]),

                Section::make('Display')
                    ->columns(2)
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        TextInput::make('icon')
                            ->placeholder('heroicon-o-server-stack')
                            ->helperText('Heroicon name'),
                        TextInput::make('color')
                            ->placeholder('indigo')
                            ->helperText('Tailwind color name'),
                    ]),
            ]);
    }
}
