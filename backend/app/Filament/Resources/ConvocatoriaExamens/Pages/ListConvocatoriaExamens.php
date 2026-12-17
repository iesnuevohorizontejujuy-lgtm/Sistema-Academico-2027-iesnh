<?php

namespace App\Filament\Resources\ConvocatoriaExamens\Pages;

use App\Filament\Resources\ConvocatoriaExamens\ConvocatoriaExamenResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListConvocatoriaExamens extends ListRecords
{
    protected static string $resource = ConvocatoriaExamenResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
