<?php

namespace App\Filament\Resources\Cursos\Pages;

use App\Actions\Academico\GenerarComisionesCursoAction;
use App\Filament\Resources\Cursos\CursoResource;
use App\Models\Curso;
use Filament\Resources\Pages\CreateRecord;

class CreateCurso extends CreateRecord
{
    protected static string $resource = CursoResource::class;

    protected function afterCreate(): void
    {
        if ($this->record instanceof Curso) {
            app(GenerarComisionesCursoAction::class)->handle($this->record);
        }
    }
}
