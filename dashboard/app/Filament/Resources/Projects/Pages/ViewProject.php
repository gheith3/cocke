<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Filament\Resources\Projects\Actions\StartAgentsAction;
use App\Filament\Resources\Projects\ProjectResource;
use App\Filament\Traits\ViewPageWithTabs;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewProject extends ViewRecord
{
    use ViewPageWithTabs;

    protected static string $resource = ProjectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            StartAgentsAction::make(),
            EditAction::make(),
        ];
    }
}
