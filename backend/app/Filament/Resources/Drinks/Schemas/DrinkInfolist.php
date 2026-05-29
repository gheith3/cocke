<?php

namespace App\Filament\Resources\Drinks\Schemas;

use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class DrinkInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Drink Information')
                    ->icon('heroicon-o-beaker')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('name')
                            ->label('Name'),

                        TextEntry::make('slug')
                            ->label('Slug'),

                        TextEntry::make('description')
                            ->label('Description')
                            ->columnSpanFull(),

                        ImageEntry::make('image')
                            ->label('Image')
                            ->columnSpanFull(),
                    ]),

                Section::make('Nutritional Information')
                    ->icon('heroicon-o-chart-bar')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('calories')
                            ->label('Calories (kcal)'),

                        TextEntry::make('sugar')
                            ->label('Sugar (g)'),

                        TextEntry::make('caffeine')
                            ->label('Caffeine (mg)'),
                    ]),

                Section::make('Ingredients')
                    ->icon('heroicon-o-cube')
                    ->schema([
                        TextEntry::make('ingredients.name')
                            ->label('Ingredients')
                            ->badge()
                            ->separator(', '),
                    ]),

                Section::make('Status')
                    ->icon('heroicon-o-eye')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('is_active')
                            ->label('Active')
                            ->badge()
                            ->formatStateUsing(fn (bool $state): string => $state ? 'Active' : 'Inactive')
                            ->color(fn (bool $state): string => $state ? 'success' : 'danger'),

                        TextEntry::make('created_at')
                            ->label('Created')
                            ->dateTime('M d, Y H:i'),
                    ]),
            ]);
    }
}
