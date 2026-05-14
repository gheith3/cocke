<?php

namespace App\Filament\Resources\Tasks\Schemas;

use App\Enums\Priority;
use App\Enums\Role;
use App\Enums\TaskStatus;
use App\Enums\TaskType;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TaskForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Task')
                    ->columns(2)
                    ->components([
                        Select::make('project_id')
                            ->relationship('project', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('title')
                            ->required()
                            ->maxLength(255),
                        Textarea::make('description')
                            ->columnSpanFull()
                            ->rows(3),
                    ]),

                Section::make('Classification')
                    ->columns(3)
                    ->components([
                        Select::make('type')
                            ->options(TaskType::class)
                            ->required(),
                        Select::make('status')
                            ->options(TaskStatus::class)
                            ->default('todo')
                            ->required(),
                        Select::make('priority')
                            ->options(Priority::class)
                            ->default('normal')
                            ->required(),
                        Select::make('owner_role')
                            ->options(Role::class)
                            ->searchable()
                            ->required(),
                        Select::make('parent_task_id')
                            ->relationship('parentTask', 'title')
                            ->searchable()
                            ->preload(),
                    ]),

                Section::make('Schedule & Effort')
                    ->columns(3)
                    ->components([
                        DateTimePicker::make('deadline'),
                        DateTimePicker::make('completed_at'),
                        TextInput::make('estimated_hours')
                            ->numeric()
                            ->step(0.25),
                        TextInput::make('actual_hours')
                            ->numeric()
                            ->step(0.25),
                    ]),
            ]);
    }
}
