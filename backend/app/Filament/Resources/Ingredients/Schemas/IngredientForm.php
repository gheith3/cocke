<?php

namespace App\Filament\Resources\Ingredients\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class IngredientForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Ingredient Information')
                    ->description('Basic details about the ingredient')
                    ->icon('heroicon-o-cube')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Name')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Enter ingredient name')
                            ->live(debounce: 500)
                            ->afterStateUpdated(fn ($set, ?string $state) => $set('slug', Str::slug($state ?? ''))),

                        TextInput::make('slug')
                            ->label('Slug')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('auto-generated-from-name')
                            ->unique(ignoreRecord: true),

                        TextInput::make('icon')
                            ->label('Icon')
                            ->maxLength(255)
                            ->placeholder('heroicon-o-beaker')
                            ->helperText('Heroicon name or custom icon class')
                            ->columnSpanFull(),

                        Textarea::make('description')
                            ->label('Description')
                            ->placeholder('Enter ingredient description')
                            ->columnSpanFull(),

                        Textarea::make('benefits')
                            ->label('Benefits')
                            ->placeholder('Enter health benefits')
                            ->columnSpanFull(),
                    ]),

                Section::make('Visibility')
                    ->description('Control ingredient visibility')
                    ->icon('heroicon-o-eye')
                    ->schema([
                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true)
                            ->helperText('Inactive ingredients are hidden from the public')
                            ->onIcon('heroicon-o-check')
                            ->offIcon('heroicon-o-x-mark')
                            ->onColor('success')
                            ->offColor('danger'),
                    ]),
            ]);
    }
}
