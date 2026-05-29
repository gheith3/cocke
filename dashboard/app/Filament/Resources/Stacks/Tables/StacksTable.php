<?php

namespace App\Filament\Resources\Stacks\Tables;

use App\Enums\StackCategory;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class StacksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('category')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => StackCategory::tryFrom($state)?->getLabel() ?? $state)
                    ->color(fn (string $state): string|array|null => StackCategory::tryFrom($state)?->getColor() ?? 'gray')
                    ->sortable(),
                TextColumn::make('language')
                    ->badge()
                    ->color('gray')
                    ->placeholder('—'),
                TextColumn::make('framework')
                    ->placeholder('—')
                    ->limit(40),
                TextColumn::make('package_manager')
                    ->label('Pkg Mgr')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('instructions_file')
                    ->label('Instructions')
                    ->limit(40)
                    ->placeholder('—')
                    ->toggleable(),
                IconColumn::make('is_active')
                    ->boolean()
                    ->label('Active'),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('category')->options(StackCategory::class),
                SelectFilter::make('language')->options([
                    'PHP' => 'PHP',
                    'TypeScript' => 'TypeScript',
                    'Dart' => 'Dart',
                    'C#' => 'C#',
                    'Python' => 'Python',
                ]),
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
            ->defaultSort('category');
    }
}
