<?php

namespace App\Filament\Resources\Alumnos\RelationManagers;

use App\Filament\Resources\Cursadas\Tables\CursadasTable;
use App\Models\Alumno;
use App\Models\AlumnoCarrera;
use App\Models\Clase;
use App\Models\Cursada;
use App\Models\PeriodoInscripcionMateria;
use App\Services\Inscripcion\CarritoMateriasCheckoutService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HistoriaAcademicaRelationManager extends RelationManager
{
    protected static string $relationship = 'cursadas';

    protected static ?string $title = 'Historia académica';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return Gate::allows('view', $ownerRecord) && Gate::allows('viewAny', Cursada::class);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['clase.materia', 'clase.curso.carrera']))
            ->headerActions([
                Action::make('inscribirMaterias')
                    ->label('Inscribir a materias')
                    ->icon('heroicon-o-plus-circle')
                    ->authorize(fn (): bool => Auth::user()?->can('inscripciones_materias.manage') ?? false)
                    ->modalHeading('Inscripción administrativa a materias')
                    ->modalDescription('Esta inscripción se registra sin cobro como alta administrativa. No aplica las validaciones habituales de inscripción; indique el motivo.')
                    ->schema([
                        Select::make('carrera_id')
                            ->label('Carrera')
                            ->required()
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('clase_ids', []))
                            ->options(fn (): array => $this->carrerasDisponibles())
                            ->default(function (): int|string|null {
                                $carreras = $this->carrerasDisponibles();

                                return count($carreras) === 1 ? array_key_first($carreras) : null;
                            })
                            ->helperText('Se muestran las carreras activas del alumno que tienen un plan asignado.'),
                        Select::make('periodo_inscripcion_id')
                            ->label('Período de inscripción')
                            ->required()
                            ->searchable()
                            ->live()
                            ->default(function (): ?int {
                                $periodos = PeriodoInscripcionMateria::query()
                                    ->where('activo', true)
                                    ->limit(2)
                                    ->pluck('id');

                                return $periodos->count() === 1 ? (int) $periodos->first() : null;
                            })
                            ->afterStateUpdated(fn (Set $set) => $set('clase_ids', []))
                            ->options(fn (): array => PeriodoInscripcionMateria::query()
                                ->orderByDesc('ciclo_lectivo')
                                ->orderByDesc('id')
                                ->get()
                                ->mapWithKeys(fn (PeriodoInscripcionMateria $periodo): array => [$periodo->id => "{$periodo->nombre} ({$periodo->ciclo_lectivo})"])
                                ->all()),
                        Select::make('clase_ids')
                            ->label('Materias / comisiones')
                            ->multiple()
                            ->required()
                            ->searchable()
                            ->helperText('Se muestran las comisiones activas del ciclo, excluyendo las materias que el alumno ya está cursando.')
                            ->options(function (Get $get): array {
                                $periodo = PeriodoInscripcionMateria::query()->find($get('periodo_inscripcion_id'));

                                if (blank($get('carrera_id')) || $periodo === null) {
                                    return [];
                                }

                                return $this->clasesDisponibles((int) $get('carrera_id'), $periodo)
                                    ->with(['materia', 'curso'])
                                    ->get()
                                    ->mapWithKeys(fn (Clase $clase): array => [$clase->id => "{$clase->materia->nombre} - {$clase->curso->nombre}"])
                                    ->all();
                            }),
                        Textarea::make('motivo')
                            ->label('Motivo del alta administrativa')
                            ->default('Inscripción presencial a materias gestionada por administración.')
                            ->required()
                            ->maxLength(500),
                    ])
                    ->action(function (array $data, CarritoMateriasCheckoutService $checkoutService): void {
                        Gate::authorize('view', $this->getOwnerRecord());
                        abort_unless(Auth::user()?->can('inscripciones_materias.manage'), 403);

                        $periodo = PeriodoInscripcionMateria::query()->findOrFail($data['periodo_inscripcion_id']);
                        $ids = collect($data['clase_ids'])->map(fn ($id): int => (int) $id)->unique()->values();
                        $orden = DB::transaction(function () use ($checkoutService, $data, $ids, $periodo) {
                            $alumno = Alumno::query()->lockForUpdate()->findOrFail($this->getOwnerRecord()->getKey());
                            $clases = $this->clasesDisponibles((int) $data['carrera_id'], $periodo)
                                ->whereIn('id', $ids)
                                ->get();

                            if ($ids->isEmpty() || $clases->count() !== $ids->count()) {
                                throw ValidationException::withMessages(['clase_ids' => 'Una o más materias ya están inscriptas o no están disponibles para este ciclo.']);
                            }

                            if ($clases->pluck('materia_id')->unique()->count() !== $clases->count()) {
                                throw ValidationException::withMessages(['clase_ids' => 'Seleccione una sola comisión por materia.']);
                            }

                            return $checkoutService->altaAdministrativa(
                                alumno: $alumno,
                                carreraId: (int) $data['carrera_id'],
                                periodo: $periodo,
                                items: $clases->map(fn (Clase $clase): array => ['materia_id' => $clase->materia_id, 'clase_id' => $clase->id])->all(),
                                actor: Auth::user(),
                                motivo: $data['motivo'],
                            );
                        });

                        Notification::make()->title("Inscripción administrativa #{$orden->id} registrada")->success()->send();
                    }),
            ])
            ->columns([
                TextColumn::make('clase.curso.carrera.nombre')->label('Carrera')->searchable(),
                TextColumn::make('clase.curso.nombre')->label('Curso')->searchable(),
                TextColumn::make('clase.materia.nombre')->label('Materia')->searchable(),
                TextColumn::make('ciclo_lectivo')->label('Ciclo lectivo')->sortable(),
                TextColumn::make('modalidad')->label('Modalidad'),
                TextColumn::make('estado')->label('Estado')->badge(),
                TextColumn::make('nota_final')->label('Nota final')->placeholder('-'),
                TextColumn::make('fecha_nota_final')->label('Fecha de nota')->date('d/m/Y')->sortable()->placeholder('-'),
                TextColumn::make('vencimiento_regularidad')->label('Vencimiento regularidad')->date('d/m/Y')->placeholder('-'),
                TextColumn::make('cerrada_at')->label('Cierre')->dateTime('d/m/Y H:i')->placeholder('Abierta'),
            ])
            ->recordActions([CursadasTable::rectificarCursadaAction()])
            ->recordAction(fn (Cursada $record): ?string => Auth::user()?->can('update', $record) ? 'rectificarCursada' : null)
            ->recordClasses(fn (Cursada $record): ?string => Auth::user()?->can('update', $record) ? 'historia-academica-editable' : null)
            ->defaultSort('ciclo_lectivo', 'desc')
            ->emptyStateHeading('Este alumno todavía no tiene cursadas registradas');
    }

    private function clasesDisponibles(int $carreraId, PeriodoInscripcionMateria $periodo): Builder
    {
        $alumnoId = $this->getOwnerRecord()->getKey();
        $ciclo = $periodo->ciclo_lectivo;

        $materiasEnCurso = Clase::query()
            ->select('materia_id')
            ->whereHas('cursadas', fn (Builder $query): Builder => $query
                ->where('alumno_id', $alumnoId)
                ->where('ciclo_lectivo', $ciclo)
                ->where('estado', 'cursando'));

        return Clase::query()
            ->where('activa', true)
            ->whereHas('curso', fn (Builder $query): Builder => $query
                ->where('carrera_id', $carreraId)
                ->where('ciclo_lectivo', $ciclo))
            ->whereDoesntHave('cursadas', fn (Builder $query): Builder => $query
                ->where('alumno_id', $alumnoId)
                ->where('ciclo_lectivo', $ciclo))
            ->whereNotIn('materia_id', $materiasEnCurso);
    }

    private function carrerasDisponibles(): array
    {
        return AlumnoCarrera::query()
            ->where('alumno_id', $this->getOwnerRecord()->getKey())
            ->where('estado', 'activo')
            ->whereNotNull('plan_estudio_id')
            ->with('carrera')
            ->get()
            ->filter(fn (AlumnoCarrera $inscripcion): bool => $inscripcion->carrera !== null)
            ->mapWithKeys(fn (AlumnoCarrera $inscripcion): array => [$inscripcion->carrera_id => $inscripcion->carrera->nombre])
            ->all();
    }
}
