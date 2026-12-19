<?php

namespace App\Filament\Resources\Alumnos\Tables;

use App\Actions\Academico\CambiarCarreraAlumnoAction;
use App\Filament\Actions\SgaAccountActions;
use App\Models\Alumno;
use App\Models\AlumnoCarrera;
use App\Models\Carrera;
use App\Models\Materia;
use App\Models\PlanEstudio;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AlumnosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('dni')
                    ->label('DNI')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('apellido')
                    ->label('Alumno')
                    ->formatStateUsing(fn (mixed $state, Alumno $record): string => "{$record->apellido}, {$record->nombre}")
                    ->searchable(['apellido', 'nombre', 'email'])
                    ->sortable(),
                TextColumn::make('carreras_activas')
                    ->label('Tecnicatura')
                    ->state(function (Alumno $record): string {
                        $activas = $record->alumnoCarreras
                            ->where('estado', 'activo')
                            ->map(fn (AlumnoCarrera $ac): string => $ac->carrera?->nombre ?? '')
                            ->filter()
                            ->implode(' | ');

                        return $activas !== '' ? $activas : 'Sin carrera activa';
                    }),
                ToggleColumn::make('esta_activo')
                    ->label('Estado')
                    ->view('filament.estado-alumno-column')
                    ->onColor('success')
                    ->disabled(fn (Alumno $record): bool => $record->estado === 'egresado')
                    ->disabledClick(false)
                    ->authorize('update')
                    ->state(fn (Alumno $record): bool => $record->estado === 'activo')
                    ->tooltip(fn (bool $state): string => $state ? 'Dar de baja' : 'Reactivar')
                    ->updateStateUsing(function (Alumno $record, bool $state): bool|array {
                        return DB::transaction(function () use ($record, $state): bool|array {
                            $alumno = Alumno::query()->lockForUpdate()->find($record->getKey());

                            if ($alumno === null || $alumno->estado === 'egresado') {
                                return ['error' => 'No se puede cambiar el estado de este alumno.'];
                            }

                            $estado = $state ? 'activo' : 'inactivo';

                            if ($alumno->estado === $estado) {
                                return $state;
                            }

                            if (! $alumno->update(['estado' => $estado])) {
                                return ['error' => 'No se pudo guardar el estado del alumno.'];
                            }

                            DB::afterCommit(function () use ($alumno, $state): void {
                                Notification::make()
                                    ->title($state ? 'Alumno reactivado' : 'Alumno dado de baja')
                                    ->body(e("{$alumno->nombre} {$alumno->apellido}"))
                                    ->success()
                                    ->send();
                            });

                            return $state;
                        });
                    }),
            ])
            ->filters([
                SelectFilter::make('estado')
                    ->label('Estado')
                    ->options([
                        'activo' => 'Activo',
                        'egresado' => 'Egresado',
                        'inactivo' => 'Baja',
                    ]),
            ])
            ->recordActions([
                SgaAccountActions::generarCuenta(),
                Action::make('cambiarCarrera')
                    ->label('Cambiar Carrera / Plan')
                    ->icon(Heroicon::OutlinedArrowsRightLeft)
                    ->authorize(fn (Alumno $record): bool => Auth::user()?->can('changeCareer', $record) ?? false)
                    ->schema([
                        Select::make('carrera_origen_id')
                            ->label('Carrera Origen Activa')
                            ->options(fn (Alumno $record): array => $record->alumnoCarreras
                                ->where('estado', 'activo')
                                ->mapWithKeys(fn (AlumnoCarrera $ac): array => [
                                    $ac->carrera_id => $ac->carrera?->nombre ?? "Carrera #{$ac->carrera_id}",
                                ])
                                ->all())
                            ->required(),
                        Select::make('carrera_destino_id')
                            ->label('Carrera Destino')
                            ->options(fn (): array => Carrera::query()->where('activa', true)->orderBy('nombre')->pluck('nombre', 'id')->all())
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('plan_destino_id', null))
                            ->required(),
                        Select::make('plan_destino_id')
                            ->label('Plan de Estudios Destino')
                            ->options(fn (Get $get): array => $get('carrera_destino_id')
                                ? PlanEstudio::query()
                                    ->where('carrera_id', (int) $get('carrera_destino_id'))
                                    ->where('activo', true)
                                    ->orderByDesc('cohorte_desde')
                                    ->pluck('nombre', 'id')
                                    ->all()
                                : [])
                            ->live()
                            ->required(),
                        Select::make('materias_equivalentes_ids')
                            ->label('Materias a otorgar por Equivalencia (opcional)')
                            ->multiple()
                            ->options(fn (Get $get): array => $get('plan_destino_id')
                                ? Materia::query()
                                    ->whereHas('modulo', fn ($query) => $query->where('plan_estudio_id', (int) $get('plan_destino_id')))
                                    ->orderBy('nombre')
                                    ->pluck('nombre', 'id')
                                    ->all()
                                : []),
                        Textarea::make('motivo')
                            ->label('Motivo del cambio')
                            ->required()
                            ->maxLength(500),
                    ])
                    ->action(function (Alumno $record, array $data, CambiarCarreraAlumnoAction $cambiarCarreraAction): void {
                        /** @var User $actor */
                        $actor = Auth::user();
                        $carreraOrigen = Carrera::query()->findOrFail((int) $data['carrera_origen_id']);
                        $carreraDestino = Carrera::query()->findOrFail((int) $data['carrera_destino_id']);
                        $planDestino = PlanEstudio::query()->findOrFail((int) $data['plan_destino_id']);
                        $equivalentes = array_map('intval', (array) ($data['materias_equivalentes_ids'] ?? []));

                        $cambiarCarreraAction->handle(
                            alumno: $record,
                            carreraOrigen: $carreraOrigen,
                            carreraDestino: $carreraDestino,
                            planDestino: $planDestino,
                            motivo: (string) $data['motivo'],
                            actor: $actor,
                            materiasEquivalentesDestinoIds: $equivalentes,
                        );

                        Notification::make()
                            ->title('Cambio de carrera realizado')
                            ->body("Se registró el traspaso de {$record->apellido}, {$record->nombre} preservando el historial académico.")
                            ->success()
                            ->send();
                    }),
            ]);
    }
}
