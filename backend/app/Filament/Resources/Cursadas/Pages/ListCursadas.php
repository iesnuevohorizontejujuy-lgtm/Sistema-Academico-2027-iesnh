<?php

namespace App\Filament\Resources\Cursadas\Pages;

use App\Filament\Resources\Cursadas\CursadaResource;
use Filament\Resources\Pages\ListRecords;

class ListCursadas extends ListRecords
{
    protected static string $resource = CursadaResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
