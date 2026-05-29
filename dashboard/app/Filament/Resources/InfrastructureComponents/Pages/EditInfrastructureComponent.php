<?php

namespace App\Filament\Resources\InfrastructureComponents\Pages;

use App\Filament\Resources\InfrastructureComponents\InfrastructureComponentResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditInfrastructureComponent extends EditRecord
{
    protected static string $resource = InfrastructureComponentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
