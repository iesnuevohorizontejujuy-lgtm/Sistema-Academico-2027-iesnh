<?php

namespace App\Filament\Resources\FichaPermisoExamens\Pages;

use App\Exports\FichasPermisoExport;
use App\Filament\Resources\FichaPermisoExamens\FichaPermisoExamenResource;
use App\Models\Alumno;
use App\Models\Carrera;
use App\Models\ConvocatoriaExamen;
use App\Models\MesaExamen;
use App\Models\User;
use App\Services\Inscripcion\CarritoMesasCheckoutService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ListFichaPermisoExamens extends ListRecords
{
    protected static string $resource = FichaPermisoExamenResource::class;

    /**
     * @return list<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportarExcel')
                ->label('Exportar Excel')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->authorize(fn (): bool => Auth::user()?->can('permisos_examen.view') ?? false)
                ->schema([
                    Select::make('convocatoria_id')
                        ->label('Convocatoria (opcional)')
                        ->options(fn (): array => ConvocatoriaExamen::query()
                            ->orderByDesc('id')
                            ->pluck('nombre', 'id')
                            ->all()),
                ])
                ->action(function (array $data): BinaryFileResponse {
                    $convId = ! empty($data['convocatoria_id']) ? (int) $data['convocatoria_id'] : null;

                    return Excel::download(
                        new FichasPermisoExport($convId),
                        'permisos-examen.xlsx',
                    );
                }),

            Action::make('altaAdministrativa')
                ->label('Alta Administrativa')
                ->icon(Heroicon::OutlinedPlusCircle)
                ->authorize(fn (): bool => Auth::user()?->can('permisos_examen.manage') ?? false)
                ->schema([
                    Select::make('alumno_id')
                        ->label('Alumno')
                        ->required()
                        ->searchable()
                        ->options(fn (): array => Alumno::query()
                            ->orderBy('apellido')
                            ->limit(250)
                            ->get()
                            ->mapWithKeys(fn (Alumno $a): array => [
                                $a->id => "{$a->apellido}, {$a->nombre} (DNI {$a->dni})",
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
                    Select::make('convocatoria_id')
                        ->label('Convocatoria')
                        ->required()
                        ->live()
                        ->options(fn (): array => ConvocatoriaExamen::query()
                            ->orderByDesc('id')
                            ->pluck('nombre', 'id')
                            ->all()),
                    Select::make('condicion')
                        ->label('Condición')
                        ->options([
                            'regular' => 'Regular',
                            'libre' => 'Libre',
                        ])
                        ->required()
                        ->default('regular'),
                    Select::make('mesa_examen_ids')
                        ->label('Mesas de examen')
                        ->multiple()
                        ->required()
                        ->searchable()
                        ->options(function (Get $get): array {
                            $carreraId = $get('carrera_id');
                            $convId = $get('convocatoria_id');

                            if (blank($carreraId) || blank($convId)) {
                                return [];
                            }

                            return MesaExamen::query()
                                ->where('convocatoria_id', $convId)
                                ->where('estado', 'abierta')
                                ->whereHas('materia', fn ($q) => $q->where('carrera_id', $carreraId))
                                ->with('materia')
                                ->get()
                                ->mapWithKeys(fn (MesaExamen $mesa): array => [
                                    $mesa->id => "{$mesa->materia->nombre} ({$mesa->fecha->format('d/m/Y')})",
                                ])
                                ->all();
                        }),
                    Textarea::make('motivo')
                        ->label('Motivo de alta administrativa')
                        ->required()
                        ->maxLength(500),
                ])
                ->action(function (array $data, CarritoMesasCheckoutService $checkoutService): void {
                    /** @var Alumno $alumno */
                    $alumno = Alumno::query()->findOrFail((int) $data['alumno_id']);
                    /** @var ConvocatoriaExamen $convocatoria */
                    $convocatoria = ConvocatoriaExamen::query()->findOrFail((int) $data['convocatoria_id']);
                    /** @var User $actor */
                    $actor = Auth::user();

                    $ficha = $checkoutService->altaAdministrativa(
                        alumno: $alumno,
                        carreraId: (int) $data['carrera_id'],
                        convocatoria: $convocatoria,
                        mesaExamenIds: array_map('intval', (array) $data['mesa_examen_ids']),
                        actor: $actor,
                        motivo: (string) $data['motivo'],
                        condicion: (string) $data['condicion'],
                    );

                    Notification::make()
                        ->title("Permiso #{$ficha->id} generado")
                        ->success()
                        ->send();
                }),
        ];
    }
}
