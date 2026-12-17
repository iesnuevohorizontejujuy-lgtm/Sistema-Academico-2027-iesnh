<?php

namespace App\Filament\Resources\TipoTramites\Pages;

use App\Filament\Resources\TipoTramites\TipoTramiteResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTipoTramite extends EditRecord
{
    protected static string $resource = TipoTramiteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
