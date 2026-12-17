<?php

namespace App\Filament\Resources\OdijCarreraEquivalencias\Pages;

use App\Filament\Resources\OdijCarreraEquivalencias\OdijCarreraEquivalenciaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListOdijCarreraEquivalencias extends ListRecords
{
    protected static string $resource = OdijCarreraEquivalenciaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
