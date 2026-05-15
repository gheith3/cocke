<?php

namespace App\Filament\Resources\Projects\RelationManagers;

use App\Enums\Priority;
use App\Enums\ProjectUpdateKind;
use App\Enums\ProjectUpdateStatus;
use App\Models\ProjectUpdate;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class UpdatesRelationManager extends RelationManager
{
    protected static string $relationship = 'updates';

    protected static ?string $title = 'Owner Updates (Feedback Loop)';

    protected static string|BackedEnum|null $icon = 'heroicon-o-chat-bubble-left-right';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label('Short headline')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),

                Textarea::make('description')
                    ->label('What needs to change?')
                    ->required()
                    ->rows(4)
                    ->columnSpanFull(),

                Select::make('kind')
                    ->options(ProjectUpdateKind::options())
                    ->default(ProjectUpdateKind::Feedback->value)
                    ->required()
                    ->reactive()
                    ->afterStateUpdated(function ($state, callable $set) {
                        if ($state && ($k = ProjectUpdateKind::tryFrom($state))) {
                            $set('suggested_role', $k->suggestedRole());
                        }
                    }),

                Select::make('priority')
                    ->options(Priority::options())
                    ->default(Priority::Normal->value)
                    ->required(),

                Select::make('status')
                    ->options(ProjectUpdateStatus::options())
                    ->default(ProjectUpdateStatus::Pending->value)
                    ->disabled(fn ($context) => $context === 'create')
                    ->required(),

                TextInput::make('suggested_role')
                    ->label('Suggested owner role')
                    ->maxLength(64)
                    ->helperText('Auto-filled from kind. PM can override.'),

                TextInput::make('requested_by')
                    ->default('owner')
                    ->maxLength(64),

                KeyValue::make('metadata')
                    ->keyLabel('Field')
                    ->valueLabel('Value')
                    ->helperText('Optional structured context (e.g. page=/about, element=hero)')
                    ->columnSpanFull(),

                Textarea::make('resolution_notes')
                    ->rows(3)
                    ->columnSpanFull()
                    ->visible(fn ($context) => $context === 'edit'),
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
                    ->limit(60),

                TextColumn::make('kind')
                    ->badge()
                    ->sortable(),

                TextColumn::make('priority')
                    ->badge()
                    ->sortable(),

                TextColumn::make('status')
                    ->badge()
                    ->sortable(),

                TextColumn::make('suggested_role')
                    ->label('Routed to')
                    ->toggleable(),

                TextColumn::make('tasks_count')
                    ->label('Tasks')
                    ->counts('tasks')
                    ->badge()
                    ->color('info'),

                TextColumn::make('created_at')
                    ->dateTime('M j, H:i')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('completed_at')
                    ->dateTime('M j, H:i')
                    ->sortable()
                    ->toggleable()
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(ProjectUpdateStatus::options())
                    ->multiple(),

                SelectFilter::make('kind')
                    ->options(ProjectUpdateKind::options())
                    ->multiple(),

                SelectFilter::make('priority')
                    ->options(Priority::options())
                    ->multiple(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Add update')
                    ->icon('heroicon-o-plus')
                    ->modalHeading('Add owner update / feedback'),
            ])
            ->recordActions([
                EditAction::make(),

                Action::make('mark_done')
                    ->label('Mark done')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (ProjectUpdate $u) => in_array($u->status?->value, ProjectUpdateStatus::openValues(), true))
                    ->form([
                        Textarea::make('resolution_notes')->rows(3)->label('Resolution notes (optional)'),
                    ])
                    ->action(function (ProjectUpdate $u, array $data) {
                        $u->status = ProjectUpdateStatus::Done;
                        $u->completed_at = $u->completed_at ?: now();
                        if (! empty($data['resolution_notes'])) {
                            $u->resolution_notes = $data['resolution_notes'];
                        }
                        $u->save();
                    }),

                Action::make('defer')
                    ->label('Defer')
                    ->icon('heroicon-o-pause-circle')
                    ->color('gray')
                    ->visible(fn (ProjectUpdate $u) => in_array($u->status?->value, ProjectUpdateStatus::openValues(), true))
                    ->form([
                        Textarea::make('resolution_notes')->rows(3)->required()->label('Why deferred?'),
                    ])
                    ->action(function (ProjectUpdate $u, array $data) {
                        $u->status = ProjectUpdateStatus::Deferred;
                        $u->deferred_at = now();
                        $u->resolution_notes = $data['resolution_notes'];
                        $u->save();
                    }),

                Action::make('reopen')
                    ->label('Reopen')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->visible(fn (ProjectUpdate $u) => in_array($u->status?->value, [
                        ProjectUpdateStatus::Done->value,
                        ProjectUpdateStatus::Deferred->value,
                        ProjectUpdateStatus::Cancelled->value,
                    ], true))
                    ->requiresConfirmation()
                    ->action(function (ProjectUpdate $u) {
                        $u->status = ProjectUpdateStatus::Pending;
                        $u->completed_at = null;
                        $u->deferred_at = null;
                        $u->save();
                    }),

                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
