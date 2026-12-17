<?php

namespace App\Filament\Resources\Cursadas\Pages;

use App\Filament\Resources\Cursadas\CursadaResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCursada extends EditRecord
{
    protected static string $resource = CursadaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
