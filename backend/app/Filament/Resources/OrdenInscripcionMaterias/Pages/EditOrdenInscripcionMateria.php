<?php

namespace App\Filament\Resources\OrdenInscripcionMaterias\Pages;

use App\Filament\Resources\OrdenInscripcionMaterias\OrdenInscripcionMateriaResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditOrdenInscripcionMateria extends EditRecord
{
    protected static string $resource = OrdenInscripcionMateriaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
