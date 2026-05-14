<?php

namespace App\Filament\Resources\Employees\Schemas;

use App\Enums\Department;
use App\Enums\EmployeeStatus;
use App\Enums\Role;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class EmployeeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identity')
                    ->columns(2)
                    ->components([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label('Email address')
                            ->email()
                            ->maxLength(255),
                        Select::make('user_id')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->label('Linked Login User'),
                    ]),

                Section::make('Role')
                    ->columns(3)
                    ->components([
                        Select::make('role')
                            ->options(Role::class)
                            ->searchable()
                            ->required(),
                        Select::make('department')
                            ->options(Department::class)
                            ->searchable(),
                        Select::make('status')
                            ->options(EmployeeStatus::class)
                            ->default('active')
                            ->required(),
                        TagsInput::make('skills')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
