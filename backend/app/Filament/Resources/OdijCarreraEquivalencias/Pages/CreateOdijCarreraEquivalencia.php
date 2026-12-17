<?php

namespace App\Filament\Resources\OdijCarreraEquivalencias\Pages;

use App\Filament\Resources\OdijCarreraEquivalencias\OdijCarreraEquivalenciaResource;
use App\Support\AsocodijNombreNormalizer;
use Filament\Resources\Pages\CreateRecord;

class CreateOdijCarreraEquivalencia extends CreateRecord
{
    protected static string $resource = OdijCarreraEquivalenciaResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (empty($data['clave_externa']) && ! empty($data['nombre_externo'])) {
            $data['clave_externa'] = AsocodijNombreNormalizer::carrera((string) $data['nombre_externo']);
        }

        return $data;
    }
}
