<?php

namespace App\Filament\Resources\MesaExamens\Pages;

use App\Filament\Resources\MesaExamens\MesaExamenResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditMesaExamen extends EditRecord
{
    protected static string $resource = MesaExamenResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
