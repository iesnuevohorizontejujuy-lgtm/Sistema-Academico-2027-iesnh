<?php

namespace App\Filament\Resources\ConvocatoriaExamens\Pages;

use App\Filament\Resources\ConvocatoriaExamens\ConvocatoriaExamenResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditConvocatoriaExamen extends EditRecord
{
    protected static string $resource = ConvocatoriaExamenResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
