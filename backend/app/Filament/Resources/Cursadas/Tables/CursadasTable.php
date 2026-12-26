<?php

namespace App\Filament\Resources\Cursadas\Tables;

use App\Actions\Academico\RectificarCursadaAction;
use App\Models\Cursada;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class CursadasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('alumno.dni')
                    ->label('DNI')
                    ->searchable(),
                TextColumn::make('alumno.apellido')
                    ->label('Alumno')
                    ->formatStateUsing(fn (mixed $state, Cursada $record): string => "{$record->alumno->apellido}, {$record->alumno->nombre}")
                    ->searchable(),
                TextColumn::make('clase.materia.nombre')
                    ->label('Materia')
                    ->searchable(),
                TextColumn::make('ciclo_lectivo')
                    ->label('Ciclo'),
                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge(),
                TextColumn::make('nota_final')
                    ->label('Nota')
                    ->placeholder('-'),
                TextColumn::make('cerrada_at')
                    ->label('Cerrada')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('Abierta'),
            ])
            ->recordActions([
                static::rectificarCursadaAction(),
            ]);
    }

    public static function rectificarCursadaAction(): Action
    {
        return Action::make('rectificarCursada')
            ->label('Rectificar')
            ->icon(Heroicon::OutlinedPencilSquare)
            ->authorize(fn (Cursada $record): bool => Auth::user()?->can('update', $record) ?? false)
            ->fillForm(fn (Cursada $record): array => [
                'estado' => $record->estado,
                'nota_final' => $record->nota_final !== null && (float) $record->nota_final === (float) (int) $record->nota_final
                    ? (int) $record->nota_final
                    : $record->nota_final,
                'fecha_nota_final' => $record->fecha_nota_final?->toDateString(),
                'motivo' => 'Carga de nota realizada por Sector Administrativo',
            ])
            ->schema([
                Select::make('estado')
                    ->label('Estado')
                    ->options([
                        'cursando' => 'Cursando',
                        'promocionado' => 'Promocionado',
                        'regularizado' => 'Regularizado',
                        'libre' => 'Libre',
                        'ausente' => 'Ausente',
                        'equivalencia' => 'Equivalencia',
                    ])
                    ->required(),
                TextInput::make('nota_final')
                    ->label('Nota final')
                    ->integer()
                    ->minValue(1)
                    ->maxValue(10)
                    ->extraInputAttributes(['oninput' => "if (this.value.length > 2) this.value = this.value.slice(0, 2)"]),
                DatePicker::make('fecha_nota_final')
                    ->label('Fecha'),
                Textarea::make('motivo')
                    ->label('Motivo de rectificación')
                    ->required()
                    ->maxLength(500),
            ])
            ->action(function (Cursada $record, array $data, RectificarCursadaAction $rectificarAction): void {
                /** @var User $actor */
                $actor = Auth::user();

                $rectificarAction->handle(
                    cursada: $record,
                    nuevoEstado: (string) $data['estado'],
                    nuevaNota: isset($data['nota_final']) && $data['nota_final'] !== '' ? (float) $data['nota_final'] : null,
                    actor: $actor,
                    motivo: (string) $data['motivo'],
                    fechaNota: $data['fecha_nota_final'] ?? null,
                );

                Notification::make()
                    ->title('Cursada rectificada con respaldo en auditoría')
                    ->success()
                    ->send();
            });
    }
}
