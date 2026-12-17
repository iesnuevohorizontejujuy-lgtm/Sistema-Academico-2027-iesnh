<?php

namespace App\Filament\Resources\OrdenInscripcionMaterias\Pages;

use App\Filament\Resources\OrdenInscripcionMaterias\OrdenInscripcionMateriaResource;
use App\Models\Alumno;
use App\Models\Carrera;
use App\Models\Clase;
use App\Models\PeriodoInscripcionMateria;
use App\Models\User;
use App\Services\Inscripcion\CarritoMateriasCheckoutService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class ListOrdenInscripcionMaterias extends ListRecords
{
    protected static string $resource = OrdenInscripcionMateriaResource::class;

    /**
     * @return list<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('altaAdministrativa')
                ->label('Alta Administrativa')
                ->icon(Heroicon::OutlinedPlusCircle)
                ->authorize(fn (): bool => Auth::user()?->can('inscripciones_materias.manage') ?? false)
                ->schema([
                    Select::make('alumno_id')
                        ->label('Alumno')
                        ->required()
                        ->searchable()
                        ->options(fn (): array => Alumno::query()
                            ->orderBy('apellido')
                            ->limit(200)
                            ->get()
                            ->mapWithKeys(fn (Alumno $alumno): array => [
                                $alumno->id => "{$alumno->apellido}, {$alumno->nombre} (DNI {$alumno->dni})",
                            ])
                            ->all()),
                    Select::make('carrera_id')
                        ->label('Carrera')
                        ->required()
                        ->searchable()
                        ->live()
                        ->options(fn (): array => Carrera::query()
                            ->where('activa', true)
                            ->orderBy('nombre')
                            ->pluck('nombre', 'id')
                            ->all()),
                    Select::make('periodo_inscripcion_id')
                        ->label('Período')
                        ->required()
                        ->live()
                        ->options(fn (): array => PeriodoInscripcionMateria::query()
                            ->orderByDesc('ciclo_lectivo')
                            ->orderByDesc('id')
                            ->pluck('nombre', 'id')
                            ->all()),
                    Select::make('clase_ids')
                        ->label('Comisiones / Materias')
                        ->multiple()
                        ->required()
                        ->searchable()
                        ->options(function (Get $get): array {
                            $carreraId = $get('carrera_id');
                            $periodoId = $get('periodo_inscripcion_id');

                            if (blank($carreraId) || blank($periodoId)) {
                                return [];
                            }

                            $periodo = PeriodoInscripcionMateria::query()->find($periodoId);

                            if ($periodo === null) {
                                return [];
                            }

                            return Clase::query()
                                ->where('activa', true)
                                ->whereHas('curso', function ($query) use ($carreraId, $periodo): void {
                                    $query->where('carrera_id', $carreraId)
                                        ->where('ciclo_lectivo', $periodo->ciclo_lectivo);
                                })
                                ->with(['materia', 'curso'])
                                ->get()
                                ->mapWithKeys(fn (Clase $clase): array => [
                                    $clase->id => "{$clase->materia->nombre} — {$clase->curso->nombre}",
                                ])
                                ->all();
                        }),
                    Textarea::make('motivo')
                        ->label('Motivo de alta administrativa')
                        ->required()
                        ->maxLength(500),
                ])
                ->action(function (array $data, CarritoMateriasCheckoutService $checkoutService): void {
                    /** @var Alumno $alumno */
                    $alumno = Alumno::query()->findOrFail((int) $data['alumno_id']);
                    /** @var PeriodoInscripcionMateria $periodo */
                    $periodo = PeriodoInscripcionMateria::query()->findOrFail((int) $data['periodo_inscripcion_id']);
                    /** @var User $actor */
                    $actor = Auth::user();

                    $clases = Clase::query()
                        ->whereIn('id', (array) $data['clase_ids'])
                        ->get();

                    $items = $clases->map(static fn (Clase $clase): array => [
                        'materia_id' => $clase->materia_id,
                        'clase_id' => $clase->id,
                    ])->values()->all();

                    $orden = $checkoutService->altaAdministrativa(
                        alumno: $alumno,
                        carreraId: (int) $data['carrera_id'],
                        periodo: $periodo,
                        items: $items,
                        actor: $actor,
                        motivo: (string) $data['motivo'],
                    );

                    Notification::make()
                        ->title("Alta administrativa #{$orden->id} registrada")
                        ->success()
                        ->send();
                }),
        ];
    }
}
