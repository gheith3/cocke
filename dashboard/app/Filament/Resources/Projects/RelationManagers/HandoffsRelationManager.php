<?php

namespace App\Filament\Resources\Projects\RelationManagers;

use App\Enums\HandoffStatus;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class HandoffsRelationManager extends RelationManager
{
    protected static string $relationship = 'handoffs';

    protected static ?string $title = 'Role Handoffs';

    protected static string|BackedEnum|null $icon = 'heroicon-o-arrow-right-on-rectangle';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('from_role')
                    ->label('From role')
                    ->required()
                    ->maxLength(64),

                TextInput::make('to_role')
                    ->label('To role')
                    ->required()
                    ->maxLength(64),

                Select::make('status')
                    ->options(HandoffStatus::options())
                    ->default(HandoffStatus::Pending->value)
                    ->required(),

                DateTimePicker::make('accepted_at')
                    ->label('Accepted at'),

                Textarea::make('context')
                    ->rows(4)
                    ->columnSpanFull(),

                Textarea::make('expected_deliverable')
                    ->label('Expected deliverable')
                    ->rows(3)
                    ->columnSpanFull(),

                Textarea::make('acceptance_criteria')
                    ->label('Acceptance criteria')
                    ->rows(3)
                    ->columnSpanFull(),
            ])
            ->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('from_role')
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('task.title')
                    ->label('Task')
                    ->searchable()
                    ->limit(40)
                    ->wrap(),

                TextColumn::make('from_role')
                    ->label('From')
                    ->badge()
                    ->color('gray')
                    ->searchable(),

                TextColumn::make('to_role')
                    ->label('To')
                    ->badge()
                    ->color('info')
                    ->searchable(),

                TextColumn::make('status')
                    ->badge()
                    ->sortable(),

                TextColumn::make('context')
                    ->limit(60)
                    ->wrap()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('expected_deliverable')
                    ->label('Deliverable')
                    ->limit(50)
                    ->wrap()
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('accepted_at')
                    ->label('Accepted')
                    ->dateTime('M j, H:i')
                    ->placeholder('—')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime('M j, H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(HandoffStatus::options())
                    ->multiple()
                    ->query(fn ($query, array $data) => blank($data['values'])
                        ? $query
                        : $query->whereIn('handoffs.status', $data['values'])),
            ])
            ->headerActions([])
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
