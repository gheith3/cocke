<?php

namespace App\Filament\Widgets;

use App\Enums\Role;
use App\Services\RedisStatusService;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class RoleStatusWidget extends BaseWidget
{
    protected static ?string $heading = 'Role Status (Live, from Redis)';

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $statuses = app(RedisStatusService::class)->getRoleStatuses();
        $queues   = collect(app(RedisStatusService::class)->getQueueCounts())
            ->keyBy('role');

        $rows = collect($statuses)
            ->map(function ($r, $i) use ($queues) {
                return [
                    'id'         => $i + 1,
                    'role'       => $r['role'],
                    'role_label' => $this->labelFor($r['role']),
                    'status'     => $r['status'],
                    'queue'      => (int) ($queues->get($r['role'])['count'] ?? 0),
                ];
            })
            ->sortBy('role_label')
            ->values();

        return $table
            ->records(fn () => $rows)
            ->columns([
                TextColumn::make('role_label')
                    ->label('Role')
                    ->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'idle'    => 'gray',
                        'busy'    => 'info',
                        'blocked' => 'danger',
                        'review'  => 'warning',
                        default   => 'gray',
                    }),
                TextColumn::make('queue')
                    ->label('Queued Tasks')
                    ->numeric()
                    ->sortable(),
            ])
            ->paginated(false);
    }

    private function labelFor(string $role): string
    {
        $enum = Role::tryFrom($role);
        return $enum?->getLabel() ?? str_replace('-', ' ', ucwords($role, '-'));
    }
}
