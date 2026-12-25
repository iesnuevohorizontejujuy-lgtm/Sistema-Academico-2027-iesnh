<?php

namespace App\Filament\Resources\Alumnos\RelationManagers;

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
                            ->helperText('Seleccione primero la carrera y el período. Se muestran las comisiones activas del ciclo lectivo correspondiente.')
                            ->options(function (Get $get): array {
                                $periodo = PeriodoInscripcionMateria::query()->find($get('periodo_inscripcion_id'));

                                if (blank($get('carrera_id')) || $periodo === null) {
                                    return [];
                                }

                                return Clase::query()
                                    ->where('activa', true)
                                    ->whereHas('curso', fn (Builder $query): Builder => $query
                                        ->where('carrera_id', $get('carrera_id'))
                                        ->where('ciclo_lectivo', $periodo->ciclo_lectivo))
                                    ->with(['materia', 'curso'])
                                    ->get()
                                    ->mapWithKeys(fn (Clase $clase): array => [$clase->id => "{$clase->materia->nombre} - {$clase->curso->nombre}"])
                                    ->all();
                            }),
                        Textarea::make('motivo')
                            ->label('Motivo del alta administrativa')
                            ->required()
                            ->maxLength(500),
                    ])
                    ->action(function (array $data, CarritoMateriasCheckoutService $checkoutService): void {
                        Gate::authorize('view', $this->getOwnerRecord());
                        abort_unless(Auth::user()?->can('inscripciones_materias.manage'), 403);

                        $periodo = PeriodoInscripcionMateria::query()->findOrFail($data['periodo_inscripcion_id']);
                        $ids = collect($data['clase_ids'])->map(fn ($id): int => (int) $id)->unique()->values();
                        $clases = Clase::query()
                            ->whereIn('id', $ids)
                            ->where('activa', true)
                            ->whereHas('curso', fn (Builder $query): Builder => $query
                                ->where('carrera_id', $data['carrera_id'])
                                ->where('ciclo_lectivo', $periodo->ciclo_lectivo))
                            ->get();

                        if ($ids->isEmpty() || $clases->count() !== $ids->count() || $clases->pluck('materia_id')->unique()->count() !== $clases->count()) {
                            throw ValidationException::withMessages(['clase_ids' => 'Seleccione comisiones válidas y una sola comisión por materia.']);
                        }

                        $yaInscripto = Cursada::query()
                            ->where('alumno_id', $this->getOwnerRecord()->getKey())
                            ->where('ciclo_lectivo', $periodo->ciclo_lectivo)
                            ->whereIn('clase_id', $ids)
                            ->exists();

                        if ($yaInscripto) {
                            throw ValidationException::withMessages(['clase_ids' => 'El alumno ya tiene una cursada registrada en alguna de las comisiones seleccionadas para este ciclo.']);
                        }

                        $orden = $checkoutService->altaAdministrativa(
                            alumno: $this->getOwnerRecord(),
                            carreraId: (int) $data['carrera_id'],
                            periodo: $periodo,
                            items: $clases->map(fn (Clase $clase): array => ['materia_id' => $clase->materia_id, 'clase_id' => $clase->id])->all(),
                            actor: Auth::user(),
                            motivo: $data['motivo'],
                        );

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
            ->defaultSort('ciclo_lectivo', 'desc')
            ->emptyStateHeading('Este alumno todavía no tiene cursadas registradas');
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
