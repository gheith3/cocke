<?php

namespace App\Filament\Resources\InfrastructureComponents;

use App\Filament\Resources\InfrastructureComponents\Pages\CreateInfrastructureComponent;
use App\Filament\Resources\InfrastructureComponents\Pages\EditInfrastructureComponent;
use App\Filament\Resources\InfrastructureComponents\Pages\ListInfrastructureComponents;
use App\Filament\Resources\InfrastructureComponents\Schemas\InfrastructureComponentForm;
use App\Filament\Resources\InfrastructureComponents\Tables\InfrastructureComponentsTable;
use App\Models\InfrastructureComponent;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class InfrastructureComponentResource extends Resource
{
    protected static ?string $model = InfrastructureComponent::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Infrastructure';

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|null|\UnitEnum $navigationGroup = 'Configuration';

    protected static ?int $navigationSort = 20;

    public static function form(Schema $schema): Schema
    {
        return InfrastructureComponentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return InfrastructureComponentsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInfrastructureComponents::route('/'),
            'create' => CreateInfrastructureComponent::route('/create'),
            'edit' => EditInfrastructureComponent::route('/{record}/edit'),
        ];
    }
}
