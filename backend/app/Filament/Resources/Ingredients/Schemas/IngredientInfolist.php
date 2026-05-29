<?php

namespace App\Filament\Resources\Ingredients\Schemas;

use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class IngredientInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Ingredient Information')
                    ->icon('heroicon-o-cube')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('name')
                            ->label('Name'),

                        TextEntry::make('slug')
                            ->label('Slug'),

                        TextEntry::make('icon')
                            ->label('Icon')
                            ->placeholder('—'),

                        TextEntry::make('description')
                            ->label('Description')
                            ->columnSpanFull()
                            ->placeholder('—'),

                        TextEntry::make('benefits')
                            ->label('Benefits')
                            ->columnSpanFull()
                            ->placeholder('—'),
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
