<?php

namespace App\Filament\Resources\Projects\Tables;

use App\Enums\AgentStatus;
use App\Enums\Priority;
use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Filament\Resources\Projects\Actions\StartAgentsAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class ProjectsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold')
                    ->description(fn ($record) => $record->slug),
                TextColumn::make('client.name')
                    ->label('Client')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('type')
                    ->badge()
                    ->separator(',')
                    ->toggleable(),
                TextColumn::make('agent_status')
                    ->label('Agents')
                    ->badge(),
                TextColumn::make('current_phase')
                    ->label('Phase')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('current_role')
                    ->label('Active Role')
                    ->badge()
                    ->color('info')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('status')
                    ->label('Lifecycle')
                    ->badge()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('priority')
                    ->badge()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('budget')
                    ->money('USD')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('deadline')
                    ->date('M j, Y')
                    ->sortable()
                    ->color(fn ($state) => $state && $state->isPast() ? 'danger' : null)
                    ->toggleable(),
                TextColumn::make('started_at')
                    ->label('Agents Started')
                    ->dateTime('M j, H:i')
                    ->placeholder('—')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Updated')
                    ->since()
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('agent_status')
                    ->label('Agent Status')
                    ->options(AgentStatus::class)
                    ->multiple(),
                SelectFilter::make('status')
                    ->label('Lifecycle Status')
                    ->options(ProjectStatus::class)
                    ->multiple(),
                SelectFilter::make('type')
                    ->options(ProjectType::class)
                    ->multiple()
                    ->query(function ($query, array $data) {
                        if (empty($data['values'])) {
                            return $query;
                        }
                        return $query->where(function ($q) use ($data) {
                            foreach ($data['values'] as $v) {
                                $q->orWhereJsonContains('type', $v);
                            }
                        });
                    }),
                SelectFilter::make('priority')
                    ->options(Priority::class)
                    ->multiple(),
                SelectFilter::make('client_id')
                    ->relationship('client', 'name')
                    ->searchable()
                    ->preload()
                    ->label('Client'),
                TrashedFilter::make(),
            ])
            ->defaultSort('updated_at', 'desc')
            ->recordActions([
                ViewAction::make(),
                StartAgentsAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
