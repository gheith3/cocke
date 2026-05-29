<?php

namespace App\Filament\Widgets;

use App\Models\AlertLog;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class RecentAlertsWidget extends BaseWidget
{
    protected static ?string $heading = 'Recent Alerts';

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                AlertLog::query()
                    ->orderByDesc('raised_at')
                    ->limit(10)
            )
            ->columns([
                TextColumn::make('raised_at')
                    ->dateTime('M j, H:i')
                    ->sortable(),
                TextColumn::make('severity')
                    ->badge(),
                TextColumn::make('source')
                    ->searchable(),
                TextColumn::make('message')
                    ->wrap()
                    ->limit(80),
                TextColumn::make('resolved_at')
                    ->label('Resolved')
                    ->dateTime('M j, H:i')
                    ->placeholder('Open'),
            ])
            ->paginated(false);
    }
}
