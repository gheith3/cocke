<?php

namespace App\Filament\Resources\Projects\RelationManagers;

use App\Enums\MilestoneStatus;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class MilestonesRelationManager extends RelationManager
{
    protected static string $relationship = 'milestones';

    protected static string|BackedEnum|null $icon = 'heroicon-o-flag';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),

                Select::make('status')
                    ->options(MilestoneStatus::options())
                    ->required()
                    ->default(MilestoneStatus::Pending->value),

                TextInput::make('owner_role')
                    ->label('Owner role')
                    ->maxLength(64)
                    ->placeholder('e.g. Tech-Lead'),

                DatePicker::make('target_date'),

                DateTimePicker::make('completed_at')
                    ->label('Completed at'),

                Textarea::make('description')
                    ->rows(3)
                    ->columnSpanFull(),

                Textarea::make('summary')
                    ->rows(3)
                    ->columnSpanFull(),

                TagsInput::make('acceptance_criteria')
                    ->label('Acceptance criteria')
                    ->placeholder('Add criterion…')
                    ->columnSpanFull(),

                TagsInput::make('task_ids')
                    ->label('Linked task IDs')
                    ->placeholder('Paste task UUID…')
                    ->helperText('UUIDs of tasks that belong to this milestone.')
                    ->columnSpanFull(),
            ])
            ->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->defaultSort('target_date', 'asc')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->wrap()
                    ->limit(50),

                TextColumn::make('status')
                    ->badge()
                    ->sortable(),

                TextColumn::make('owner_role')
                    ->label('Owner')
                    ->badge()
                    ->color('info')
                    ->placeholder('—'),

                TextColumn::make('target_date')
                    ->label('Target')
                    ->date()
                    ->sortable()
                    ->placeholder('—')
                    ->color(fn ($record) => $record->target_date
                        && $record->target_date->isPast()
                        && $record->status?->value !== 'completed'
                        ? 'danger' : null),

                TextColumn::make('completed_at')
                    ->label('Completed')
                    ->date()
                    ->sortable()
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('description')
                    ->limit(60)
                    ->placeholder('—')
                    ->wrap()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(MilestoneStatus::options())
                    ->multiple(),
            ])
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
