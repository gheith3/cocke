<?php

namespace App\Filament\Resources\Skills\Tables;

use App\Enums\Role;
use App\Enums\SkillCategory;
use App\Models\Stack;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class SkillsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable(['name', 'slug', 'when_to_use'])
                    ->sortable()
                    ->weight('bold')
                    ->wrap(),
                TextColumn::make('role')
                    ->badge()
                    ->placeholder('any role')
                    ->formatStateUsing(fn (?string $state): string => Role::tryFromName($state)?->getLabel() ?? '—')
                    ->color(fn (?string $state) => Role::tryFromName($state)?->getColor() ?? 'gray'),
                TextColumn::make('stack.name')
                    ->label('Stack')
                    ->badge()
                    ->color('indigo')
                    ->placeholder('any stack'),
                TextColumn::make('category')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => SkillCategory::tryFrom($state)?->getLabel() ?? $state)
                    ->color(fn (string $state) => SkillCategory::tryFrom($state)?->getColor() ?? 'gray')
                    ->sortable(),
                TextColumn::make('priority')
                    ->sortable()
                    ->badge()
                    ->color(fn (int $state) => match (true) {
                        $state >= 90 => 'danger',
                        $state >= 70 => 'warning',
                        $state >= 50 => 'success',
                        default      => 'gray',
                    }),
                IconColumn::make('is_active')
                    ->boolean()
                    ->label('Active'),
                TextColumn::make('version')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('role')
                    ->label('Role')
                    ->options(Role::options()),
                SelectFilter::make('stack_id')
                    ->label('Stack')
                    ->options(fn () => Stack::query()->orderBy('name')->pluck('name', 'id')),
                SelectFilter::make('category')->options(SkillCategory::class),
                TernaryFilter::make('is_active'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('priority', 'desc');
    }
}
