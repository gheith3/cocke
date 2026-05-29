<?php

namespace App\Filament\Resources\Drinks\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class DrinkForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Drink Information')
                    ->description('Basic details about the drink')
                    ->icon('heroicon-o-beaker')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Name')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Enter drink name')
                            ->live(debounce: 500)
                            ->afterStateUpdated(fn ($set, ?string $state) => $set('slug', Str::slug($state ?? ''))),

                        TextInput::make('slug')
                            ->label('Slug')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('auto-generated-from-name')
                            ->unique(ignoreRecord: true),

                        Textarea::make('description')
                            ->label('Description')
                            ->placeholder('Enter drink description')
                            ->columnSpanFull(),

                        FileUpload::make('image')
                            ->label('Image')
                            ->image()
                            ->imageEditor()
                            ->directory('drinks')
                            ->columnSpanFull(),
                    ]),

                Section::make('Nutritional Information')
                    ->description('Nutritional values per serving')
                    ->icon('heroicon-o-chart-bar')
                    ->columns(3)
                    ->schema([
                        TextInput::make('calories')
                            ->label('Calories (kcal)')
                            ->numeric()
                            ->default(0)
                            ->minValue(0),

                        TextInput::make('sugar')
                            ->label('Sugar (g)')
                            ->numeric()
                            ->default(0)
                            ->minValue(0),

                        TextInput::make('caffeine')
                            ->label('Caffeine (mg)')
                            ->numeric()
                            ->default(0)
                            ->minValue(0),
                    ]),

                Section::make('Ingredients')
                    ->description('Select ingredients in this drink')
                    ->icon('heroicon-o-cube')
                    ->schema([
                        Select::make('ingredients')
                            ->label('Ingredients')
                            ->multiple()
                            ->relationship('ingredients', 'name')
                            ->preload()
                            ->native(false)
                            ->columnSpanFull(),
                    ]),

                Section::make('Visibility')
                    ->description('Control drink visibility')
                    ->icon('heroicon-o-eye')
                    ->schema([
                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true)
                            ->helperText('Inactive drinks are hidden from the public')
                            ->onIcon('heroicon-o-check')
                            ->offIcon('heroicon-o-x-mark')
                            ->onColor('success')
                            ->offColor('danger'),
                    ]),
            ]);
    }
}
