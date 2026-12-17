<?php

namespace App\Filament\Resources\Alumnos\Pages;

use App\Actions\Auth\AprovisionarCuentaSgaAction;
use App\Filament\Resources\Alumnos\AlumnoResource;
use App\Models\Alumno;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateAlumno extends CreateRecord
{
    protected static string $resource = AlumnoResource::class;

    protected function afterCreate(): void
    {
        /** @var Alumno $alumno */
        $alumno = $this->record;
        $user = app(AprovisionarCuentaSgaAction::class)->paraAlumno($alumno);

        Notification::make()
            ->title('Cuenta SGA generada automáticamente')
            ->body("Usuario: {$user->userName} | Clave inicial: {$user->userName}.")
            ->success()
            ->send();
    }
}
