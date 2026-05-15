<?php

namespace App\Filament\Resources\Projects\RelationManagers;

use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TimeLogsRelationManager extends RelationManager
{
    protected static string $relationship = 'timeLogs';

    protected static ?string $title = 'Time Logs';

    protected static string|BackedEnum|null $icon = 'heroicon-o-clock';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('role')
                    ->required()
                    ->maxLength(64)
                    ->placeholder('e.g. Backend-Developer'),

                TextInput::make('hours')
                    ->required()
                    ->numeric()
                    ->step(0.25)
                    ->minValue(0.25)
                    ->suffix('h'),

                DateTimePicker::make('logged_at')
                    ->label('Logged at')
                    ->required()
                    ->default(now()),

                TextInput::make('task_id')
                    ->label('Task ID')
                    ->helperText('UUID of the related task (optional).')
                    ->maxLength(36),

                Textarea::make('notes')
                    ->rows(3)
                    ->columnSpanFull(),
            ])
            ->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('role')
            ->defaultSort('logged_at', 'desc')
            ->columns([
                TextColumn::make('task.title')
                    ->label('Task')
                    ->searchable()
                    ->limit(40)
                    ->wrap()
                    ->placeholder('— (project-level)'),

                TextColumn::make('role')
                    ->badge()
                    ->color('info')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('hours')
                    ->suffix('h')
                    ->sortable()
                    ->summarize(Sum::make()->label('Total hours')->suffix('h')),

                TextColumn::make('notes')
                    ->limit(60)
                    ->wrap()
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('logged_at')
                    ->label('Logged')
                    ->dateTime('M j, Y H:i')
                    ->sortable(),
            ])
            ->filters([])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
