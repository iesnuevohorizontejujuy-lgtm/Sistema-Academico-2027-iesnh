<?php

namespace App\Filament\Resources\Cursos\RelationManagers;

use App\Filament\Actions\CambiarCursoAlumnoAction;
use App\Filament\Actions\VerPagosInscripcionAction;
use App\Filament\Resources\Alumnos\AlumnoResource;
use App\Models\Alumno;
use App\Models\AlumnoCurso;
use App\Models\Curso;
use App\Services\Inscripcion\CambiarCursoAlumnoService;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class AlumnosInscriptosRelationManager extends RelationManager
{
    protected static string $relationship = 'alumnoCursos';

    protected static ?string $title = 'Alumnos inscriptos';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return Gate::allows('view', $ownerRecord) && Gate::allows('viewAny', Alumno::class);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query): Builder {
                Gate::authorize('view', $this->getOwnerRecord());
                Gate::authorize('viewAny', Alumno::class);

                return $query->with(['alumno', 'curso']);
            })
            ->columns([
                TextColumn::make('alumno.dni')
                    ->label('DNI')
                    ->searchable(),
                TextColumn::make('alumno.apellido')
                    ->label('Apellido')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('alumno.nombre')
                    ->label('Nombre')
                    ->searchable(),
                TextColumn::make('nro_ficha')
                    ->label('N.º de ficha')
                    ->placeholder('Sin ficha'),
                TextColumn::make('fecha_inscripcion')
                    ->label('Fecha de inscripción')
                    ->date('d/m/Y')
                    ->placeholder('Sin fecha'),
                TextColumn::make('matricula_pagada')
                    ->label('Matrícula')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Pagada' : 'Impaga')
                    ->color(fn (bool $state): string => $state ? 'success' : 'warning'),
                TextColumn::make('cuotas_odij')
                    ->label('Cuotas pagadas')
                    ->state(function (AlumnoCurso $record): ?string {
                        $cuotas = $record->cuotas_odij;

                        if (empty($cuotas)) {
                            return null;
                        }

                        $pagadas = count(array_filter($cuotas, fn (mixed $pagada): bool => $pagada === true));

                        return $pagadas.' de '.count($cuotas);
                    })
                    ->placeholder('Sin datos'),
            ])
            ->recordUrl(fn (AlumnoCurso $record): ?string => $record->alumno && Gate::allows('update', $record->alumno)
                ? AlumnoResource::getUrl('edit', ['record' => $record->alumno])
                : null)
            ->recordActions([
                CambiarCursoAlumnoAction::make(),
                VerPagosInscripcionAction::make(),
            ])
            ->toolbarActions([
                BulkAction::make('cambiarCursoSeleccionados')
                    ->label('Cambiar de curso')
                    ->icon('heroicon-o-arrow-path')
                    ->authorize(fn (): bool => Gate::allows('update', $this->getOwnerRecord()) && (Auth::user()?->can('alumnos.update') ?? false))
                    ->modalHeading('Cambiar de curso a los alumnos seleccionados')
                    ->modalDescription('Se conservarán las matrículas y se trasladarán las materias. Si alguna inscripción no puede cambiarse, no se modificará ningún alumno. La sincronización con ODIJ mantendrá los cursos corregidos y actualizará los pagos recibidos.')
                    ->schema([
                        Select::make('curso_destino_id')
                            ->label('Curso de destino')
                            ->required()
                            ->searchable()
                            ->options(function (): array {
                                /** @var Curso $origen */
                                $origen = $this->getOwnerRecord();

                                return Curso::query()
                                    ->where('carrera_id', $origen->carrera_id)
                                    ->where('modulo_id', $origen->modulo_id)
                                    ->where('ciclo_lectivo', $origen->ciclo_lectivo)
                                    ->where('estado', 'activo')
                                    ->whereKeyNot($origen->id)
                                    ->with('modulo')
                                    ->orderBy('nombre')
                                    ->get()
                                    ->mapWithKeys(fn (Curso $curso): array => [$curso->id => "{$curso->modulo->nombre} - {$curso->nombre} - {$curso->turno->label()} - Ciclo {$curso->ciclo_lectivo}"])
                                    ->all();
                            })
                            ->helperText('Cursos activos de la misma carrera, año y ciclo lectivo.'),
                        Textarea::make('motivo')
                            ->label('Motivo del cambio')
                            ->default('Corrección de turno y/o división asignados incorrectamente.')
                            ->required()
                            ->maxLength(500),
                    ])
                    ->action(function (Collection $records, array $data, CambiarCursoAlumnoService $service): void {
                        $origen = $this->getOwnerRecord();
                        Gate::authorize('update', $origen);
                        $destino = Curso::query()->findOrFail($data['curso_destino_id']);
                        Gate::authorize('update', $destino);

                        DB::transaction(function () use ($records, $data, $service, $origen, $destino): void {
                            foreach ($records->sortBy('id') as $seleccionada) {
                                /** @var AlumnoCurso $inscripcion */
                                $inscripcion = AlumnoCurso::query()->with('alumno')->lockForUpdate()->findOrFail($seleccionada->id);
                                if ($inscripcion->curso_id !== $origen->getKey()) {
                                    throw ValidationException::withMessages(['curso_destino_id' => 'Una inscripción ya no pertenece al curso de origen. Actualizá la página y volvé a seleccionar.']);
                                }

                                Gate::authorize('update', $inscripcion->alumno);

                                try {
                                    $service->handle($inscripcion, $destino, Auth::user(), trim($data['motivo']));
                                } catch (ValidationException $exception) {
                                    $mensaje = collect($exception->errors())->flatten()->first();
                                    $alumno = $inscripcion->alumno;

                                    throw ValidationException::withMessages([
                                        'curso_destino_id' => "{$alumno->apellido}, {$alumno->nombre}: {$mensaje}",
                                    ]);
                                }
                            }
                        });

                        Notification::make()->title('Alumnos cambiados de curso')->body("Se cambiaron {$records->count()} alumnos.")->success()->send();
                    })
                    ->deselectRecordsAfterCompletion(),
            ])
            ->defaultSort('alumno.apellido')
            ->emptyStateHeading('Este curso todavía no tiene alumnos inscriptos');
    }
}
