<?php

namespace App\Filament\Resources\TipoTramites\Pages;

use App\Filament\Resources\TipoTramites\TipoTramiteResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTipoTramites extends ListRecords
{
    protected static string $resource = TipoTramiteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
