<?php

namespace App\Filament\Resources\Projects\RelationManagers;

use App\Enums\Priority;
use App\Enums\TaskStatus;
use App\Enums\TaskType;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TasksRelationManager extends RelationManager
{
    protected static string $relationship = 'tasks';

    protected static string|BackedEnum|null $icon = 'heroicon-o-clipboard-document-list';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),

                Select::make('type')
                    ->options(TaskType::options())
                    ->required()
                    ->default(TaskType::Feature->value),

                Select::make('status')
                    ->options(TaskStatus::options())
                    ->required()
                    ->default(TaskStatus::Todo->value),

                Select::make('priority')
                    ->options(Priority::options())
                    ->default(Priority::Normal->value),

                TextInput::make('owner_role')
                    ->label('Owner role')
                    ->maxLength(64)
                    ->placeholder('e.g. Backend-Developer'),

                Textarea::make('description')
                    ->rows(3)
                    ->columnSpanFull(),

                Textarea::make('summary')
                    ->rows(3)
                    ->columnSpanFull(),

                Textarea::make('blockers')
                    ->rows(2)
                    ->columnSpanFull(),

                TextInput::make('branch')
                    ->maxLength(255)
                    ->placeholder('feat/task-name'),

                TextInput::make('pr_url')
                    ->label('PR URL')
                    ->url()
                    ->maxLength(500),

                TextInput::make('commit_sha')
                    ->label('Commit SHA')
                    ->maxLength(40),

                TextInput::make('estimated_hours')
                    ->label('Estimated hours')
                    ->numeric()
                    ->step(0.5)
                    ->minValue(0),

                TextInput::make('actual_hours')
                    ->label('Actual hours')
                    ->numeric()
                    ->step(0.5)
                    ->minValue(0),

                DatePicker::make('deadline'),

                DatePicker::make('completed_at')
                    ->label('Completed at'),

                TagsInput::make('deliverables')
                    ->placeholder('Add deliverable…')
                    ->columnSpanFull(),

                TagsInput::make('links')
                    ->placeholder('Add link…')
                    ->columnSpanFull(),
            ])
            ->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->wrap()
                    ->limit(50),

                TextColumn::make('type')
                    ->badge()
                    ->sortable(),

                TextColumn::make('status')
                    ->badge()
                    ->sortable(),

                TextColumn::make('priority')
                    ->badge()
                    ->sortable(),

                TextColumn::make('owner_role')
                    ->label('Owner')
                    ->badge()
                    ->color('info')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('estimated_hours')
                    ->label('Est.')
                    ->suffix('h')
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('actual_hours')
                    ->label('Act.')
                    ->suffix('h')
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('branch')
                    ->placeholder('—')
                    ->limit(30)
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('pr_url')
                    ->label('PR')
                    ->url(fn ($record) => $record->pr_url)
                    ->openUrlInNewTab()
                    ->placeholder('—')
                    ->limit(20)
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('deadline')
                    ->date()
                    ->sortable()
                    ->placeholder('—')
                    ->color(fn ($record) => $record->deadline && $record->deadline->isPast()
                        && ! in_array($record->status?->value, ['completed', 'cancelled'], true)
                        ? 'danger' : null),

                TextColumn::make('completed_at')
                    ->label('Completed')
                    ->date()
                    ->sortable()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(TaskStatus::options())
                    ->multiple(),

                SelectFilter::make('type')
                    ->options(TaskType::options())
                    ->multiple(),

                SelectFilter::make('priority')
                    ->options(Priority::options())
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
