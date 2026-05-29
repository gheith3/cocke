<?php

namespace App\Filament\Resources\Clients\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ClientInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identity')
                    ->columns(3)
                    ->components([
                        TextEntry::make('name')
                            ->weight('bold'),
                        TextEntry::make('industry')
                            ->placeholder('—'),
                        TextEntry::make('status')
                            ->badge(),
                    ]),

                Section::make('Contact')
                    ->columns(2)
                    ->components([
                        TextEntry::make('contact_email')
                            ->icon('heroicon-o-envelope')
                            ->copyable()
                            ->placeholder('—'),
                        TextEntry::make('contact_phone')
                            ->icon('heroicon-o-phone')
                            ->copyable()
                            ->placeholder('—'),
                    ]),

                Section::make('Commercial')
                    ->columns(3)
                    ->components([
                        TextEntry::make('contract_value')
                            ->money('USD')
                            ->placeholder('—'),
                        TextEntry::make('projects_count')
                            ->label('Projects')
                            ->state(fn ($record) => $record->projects()->count()),
                        TextEntry::make('created_at')
                            ->label('Client Since')
                            ->date('M j, Y'),
                    ]),

                Section::make('Notes')
                    ->components([
                        TextEntry::make('notes')
                            ->hiddenLabel()
                            ->placeholder('No notes yet.')
                            ->columnSpanFull(),
                    ])
                    ->collapsible(),
            ]);
    }
}
