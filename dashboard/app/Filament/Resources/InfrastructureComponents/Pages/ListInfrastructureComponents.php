<?php

namespace App\Filament\Resources\InfrastructureComponents\Pages;

use App\Filament\Resources\InfrastructureComponents\InfrastructureComponentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListInfrastructureComponents extends ListRecords
{
    protected static string $resource = InfrastructureComponentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
