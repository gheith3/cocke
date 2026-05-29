<?php

namespace App\Filament\Resources\Decisions\Schemas;

use App\Enums\DecisionStatus;
use App\Enums\Impact;
use App\Enums\Role;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DecisionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Context')
                    ->columns(2)
                    ->components([
                        Select::make('project_id')
                            ->relationship('project', 'name')
                            ->searchable()
                            ->preload(),
                        Select::make('task_id')
                            ->relationship('task', 'title')
                            ->searchable()
                            ->preload(),
                    ]),

                Section::make('Decision')
                    ->components([
                        Textarea::make('decision')
                            ->required()
                            ->rows(2)
                            ->columnSpanFull(),
                        Textarea::make('rationale')
                            ->columnSpanFull()
                            ->rows(3),
                        Textarea::make('alternatives')
                            ->columnSpanFull()
                            ->rows(2),
                    ]),

                Section::make('Meta')
                    ->columns(3)
                    ->components([
                        Select::make('decided_by_role')
                            ->options(Role::class)
                            ->searchable()
                            ->required(),
                        Select::make('impact')
                            ->options(Impact::class)
                            ->required(),
                        Select::make('status')
                            ->options(DecisionStatus::class)
                            ->default('active')
                            ->required(),
                        DateTimePicker::make('decided_at')
                            ->required()
                            ->default(now()),
                    ]),
            ]);
    }
}
