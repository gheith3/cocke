<?php

namespace App\Filament\Resources\Drinks;

use App\Filament\Resources\Drinks\Pages\CreateDrink;
use App\Filament\Resources\Drinks\Pages\EditDrink;
use App\Filament\Resources\Drinks\Pages\ListDrinks;
use App\Filament\Resources\Drinks\Pages\ViewDrink;
use App\Filament\Resources\Drinks\Schemas\DrinkForm;
use App\Filament\Resources\Drinks\Schemas\DrinkInfolist;
use App\Filament\Resources\Drinks\Tables\DrinksTable;
use App\Models\Drink;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;
use BackedEnum;

class DrinkResource extends Resource
{
    protected static ?string $model = Drink::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;
    protected static UnitEnum|string|null $navigationGroup = 'Products';

    protected static ?int $navigationSort = 1;
    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return DrinkForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return DrinkInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DrinksTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListDrinks::route('/'),
            'create' => CreateDrink::route('/create'),
            'view'   => ViewDrink::route('/{record}'),
            'edit'   => EditDrink::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
