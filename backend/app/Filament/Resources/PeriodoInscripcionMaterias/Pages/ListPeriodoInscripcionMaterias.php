<?php

namespace App\Filament\Resources\PeriodoInscripcionMaterias\Pages;

use App\Filament\Resources\PeriodoInscripcionMaterias\PeriodoInscripcionMateriaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPeriodoInscripcionMaterias extends ListRecords
{
    protected static string $resource = PeriodoInscripcionMateriaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
