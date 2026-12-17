<?php

namespace App\Filament\Resources\OdijCarreraEquivalencias\Pages;

use App\Filament\Resources\OdijCarreraEquivalencias\OdijCarreraEquivalenciaResource;
use App\Support\AsocodijNombreNormalizer;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditOdijCarreraEquivalencia extends EditRecord
{
    protected static string $resource = OdijCarreraEquivalenciaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (empty($data['clave_externa']) && ! empty($data['nombre_externo'])) {
            $data['clave_externa'] = AsocodijNombreNormalizer::carrera((string) $data['nombre_externo']);
        }

        return $data;
    }
}
