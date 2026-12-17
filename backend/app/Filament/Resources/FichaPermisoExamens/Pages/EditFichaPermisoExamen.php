<?php

namespace App\Filament\Resources\FichaPermisoExamens\Pages;

use App\Filament\Resources\FichaPermisoExamens\FichaPermisoExamenResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditFichaPermisoExamen extends EditRecord
{
    protected static string $resource = FichaPermisoExamenResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
