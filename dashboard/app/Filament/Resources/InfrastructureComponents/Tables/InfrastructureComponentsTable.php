<?php

namespace App\Filament\Resources\InfrastructureComponents\Tables;

use App\Enums\InfrastructureCategory;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class InfrastructureComponentsTable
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
                    ->formatStateUsing(fn (string $state): string => InfrastructureCategory::tryFrom($state)?->getLabel() ?? $state)
                    ->color(fn (string $state): string|array|null => InfrastructureCategory::tryFrom($state)?->getColor() ?? 'gray')
                    ->sortable(),
                TextColumn::make('version')
                    ->badge()
                    ->color('gray')
                    ->placeholder('—'),
                TextColumn::make('docker_image')
                    ->fontFamily('mono')
                    ->size('xs')
                    ->limit(40)
                    ->placeholder('—'),
                TextColumn::make('default_ports')
                    ->label('Ports')
                    ->formatStateUsing(function ($state) {
                        if (! is_array($state)) return '—';
                        return collect($state)->pluck('port')->implode(', ');
                    })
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
                SelectFilter::make('category')->options(InfrastructureCategory::class),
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
