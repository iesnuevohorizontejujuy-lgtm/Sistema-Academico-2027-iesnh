<?php

namespace App\Filament\Resources\Docentes\Pages;

use App\Filament\Actions\SgaAccountActions;
use App\Filament\Resources\Docentes\DocenteResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDocente extends EditRecord
{
    protected static string $resource = DocenteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            SgaAccountActions::generarCuenta(function (): void {
                $this->record->refresh();
                $this->refreshFormData(['user_id']);
            }),
            SgaAccountActions::blanquearClave(function (): void {
                $this->record->refresh();
            }),
            DeleteAction::make(),
        ];
    }
}
