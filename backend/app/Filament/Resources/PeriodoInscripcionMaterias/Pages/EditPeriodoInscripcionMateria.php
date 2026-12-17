<?php

namespace App\Filament\Resources\PeriodoInscripcionMaterias\Pages;

use App\Filament\Resources\PeriodoInscripcionMaterias\PeriodoInscripcionMateriaResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditPeriodoInscripcionMateria extends EditRecord
{
    protected static string $resource = PeriodoInscripcionMateriaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
