<?php

namespace App\Filament\Resources\Alumnos\Pages;

use App\Filament\Actions\SgaAccountActions;
use App\Filament\Resources\Alumnos\AlumnoResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAlumno extends EditRecord
{
    protected static string $resource = AlumnoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            SgaAccountActions::generarCuenta(function (): void {
                $this->record->refresh();
            }),
            SgaAccountActions::blanquearClave(function (): void {
                $this->record->refresh();
            }),
            DeleteAction::make(),
        ];
    }
}
