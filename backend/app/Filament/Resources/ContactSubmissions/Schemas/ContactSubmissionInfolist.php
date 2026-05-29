<?php

namespace App\Filament\Resources\ContactSubmissions\Schemas;

use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class ContactSubmissionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Contact Information')
                    ->icon('heroicon-o-user')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('name')
                            ->label('Name'),

                        TextEntry::make('email')
                            ->label('Email'),

                        TextEntry::make('subject')
                            ->label('Subject')
                            ->columnSpanFull(),

                        TextEntry::make('message')
                            ->label('Message')
                            ->columnSpanFull(),
                    ]),

                Section::make('Status')
                    ->icon('heroicon-o-eye')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('status')
                            ->label('Status')
                            ->badge(),

                        TextEntry::make('created_at')
                            ->label('Submitted')
                            ->dateTime('M d, Y H:i'),

                        TextEntry::make('updated_at')
                            ->label('Updated')
                            ->dateTime('M d, Y H:i'),
                    ]),
            ]);
    }
}
