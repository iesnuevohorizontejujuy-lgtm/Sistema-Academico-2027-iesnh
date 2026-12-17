<?php

namespace App\Filament\Resources\MesaExamens\Pages;

use App\Actions\Mesas\GenerarMesasPorConvocatoriaAction;
use App\Enums\LlamadoExamen;
use App\Enums\Turno;
use App\Filament\Resources\MesaExamens\MesaExamenResource;
use App\Models\Carrera;
use App\Models\ConvocatoriaExamen;
use App\Models\Materia;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class ListMesaExamens extends ListRecords
{
    protected static string $resource = MesaExamenResource::class;

    /**
     * @return list<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            Action::make('generarMesasMasivas')
                ->label('Generar Mesas Masivas')
                ->icon(Heroicon::OutlinedSquaresPlus)
                ->authorize(fn (): bool => Auth::user()?->can('mesas_examen.manage') ?? false)
                ->schema([
                    Select::make('convocatoria_id')
                        ->label('Convocatoria')
                        ->required()
                        ->options(fn (): array => ConvocatoriaExamen::query()
                            ->orderByDesc('id')
                            ->pluck('nombre', 'id')
                            ->all()),
                    Select::make('carrera_id')
                        ->label('Carrera')
                        ->required()
                        ->searchable()
                        ->options(fn (): array => Carrera::query()
                            ->where('activa', true)
                            ->orderBy('nombre')
                            ->pluck('nombre', 'id')
                            ->all()),
                    TextInput::make('anio')
                        ->label('Año (opcional)')
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(6),
                    Select::make('llamado')
                        ->label('Llamado')
                        ->options(collect(LlamadoExamen::cases())->mapWithKeys(
                            fn (LlamadoExamen $case): array => [$case->value => $case->label()],
                        )->all())
                        ->required()
                        ->default(LlamadoExamen::PrimerLlamado->value),
                    DatePicker::make('fecha')
                        ->label('Fecha')
                        ->required(),
                    TimePicker::make('hora')
                        ->label('Hora')
                        ->seconds(false),
                    DateTimePicker::make('fecha_limite_inscripcion')
                        ->label('Límite de inscripción'),
                    Select::make('turno')
                        ->label('Turno')
                        ->options(collect(Turno::cases())->mapWithKeys(
                            fn (Turno $case): array => [$case->value => $case->label()],
                        )->all()),
                    TextInput::make('ciclo_lectivo')
                        ->label('Ciclo lectivo')
                        ->numeric()
                        ->required()
                        ->default((int) date('Y')),
                    TextInput::make('aula')
                        ->label('Aula')
                        ->maxLength(80),
                ])
                ->action(function (array $data, GenerarMesasPorConvocatoriaAction $generador): void {
                    /** @var ConvocatoriaExamen $convocatoria */
                    $convocatoria = ConvocatoriaExamen::query()->findOrFail((int) $data['convocatoria_id']);

                    $materias = Materia::query()
                        ->where('carrera_id', (int) $data['carrera_id'])
                        ->where('activa', true)
                        ->when(! empty($data['anio']), fn ($query) => $query->where('anio', (int) $data['anio']))
                        ->orderBy('anio')
                        ->orderBy('orden')
                        ->get();

                    $generadas = $generador->handle($convocatoria, $materias, [
                        'fecha' => (string) $data['fecha'],
                        'hora' => $data['hora'] ?? null,
                        'fecha_limite_inscripcion' => $data['fecha_limite_inscripcion'] ?? null,
                        'llamado' => (string) $data['llamado'],
                        'turno' => $data['turno'] ?? null,
                        'ciclo_lectivo' => (int) $data['ciclo_lectivo'],
                        'aula' => $data['aula'] ?? null,
                    ]);

                    Notification::make()
                        ->title("{$generadas->count()} mesas procesadas para la convocatoria")
                        ->success()
                        ->send();
                }),
        ];
    }
}
