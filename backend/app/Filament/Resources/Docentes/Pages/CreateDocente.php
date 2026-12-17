<?php

namespace App\Filament\Resources\Docentes\Pages;

use App\Actions\Auth\AprovisionarCuentaSgaAction;
use App\Filament\Resources\Docentes\DocenteResource;
use App\Models\Docente;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateDocente extends CreateRecord
{
    protected static string $resource = DocenteResource::class;

    protected function afterCreate(): void
    {
        /** @var Docente $docente */
        $docente = $this->record;
        $user = app(AprovisionarCuentaSgaAction::class)->paraDocente($docente);

        Notification::make()
            ->title('Cuenta SGA vinculada automáticamente')
            ->body("Usuario: {$user->userName} | Clave inicial: {$user->userName}.")
            ->success()
            ->send();
    }
}
