<?php

namespace App\Filament\Actions;

use App\Models\AlumnoCurso;
use App\Models\Curso;
use App\Services\Inscripcion\CambiarCursoAlumnoService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class CambiarCursoAlumnoAction
{
    public static function make(): Action
    {
        return Action::make('cambiarCurso')
            ->label('Cambiar de curso')
            ->icon('heroicon-o-arrow-path')
            ->authorize(fn (AlumnoCurso $record): bool => Gate::allows('update', $record->curso) && Gate::allows('update', $record->alumno))
            ->modalHeading('Cambiar de curso')
            ->modalDescription('Se conserva la matrícula y se trasladan las materias al curso elegido. El curso corregido se mantendrá al sincronizar con ODIJ; los pagos podrán actualizarse.')
            ->schema([
                Select::make('curso_destino_id')
                    ->label('Curso de destino')
                    ->required()
                    ->searchable()
                    ->options(function (AlumnoCurso $record): array {
                        $origen = $record->curso;

                        return Curso::query()
                            ->where('carrera_id', $origen->carrera_id)
                            ->where('modulo_id', $origen->modulo_id)
                            ->where('ciclo_lectivo', $record->ciclo_lectivo)
                            ->where('estado', 'activo')
                            ->whereKeyNot($origen->id)
                            ->with('modulo')
                            ->orderBy('nombre')
                            ->get()
                            ->mapWithKeys(fn (Curso $curso): array => [$curso->id => "{$curso->modulo->nombre} - {$curso->nombre} - {$curso->turno->label()} - Ciclo {$curso->ciclo_lectivo}"])
                            ->all();
                    })
                    ->helperText('Solo se muestran cursos activos de la misma carrera, año y ciclo lectivo.'),
                Textarea::make('motivo')
                    ->label('Motivo del cambio')
                    ->default('Corrección de turno y/o división asignados incorrectamente.')
                    ->required()
                    ->maxLength(500),
            ])
            ->action(function (AlumnoCurso $record, array $data, CambiarCursoAlumnoService $service): void {
                Gate::authorize('update', $record->curso);
                Gate::authorize('update', $record->alumno);

                $destino = Curso::query()->findOrFail($data['curso_destino_id']);
                Gate::authorize('update', $destino);

                $service->handle($record, $destino, Auth::user(), trim($data['motivo']));

                Notification::make()->title('Curso actualizado')->success()->send();
            });
    }
}
