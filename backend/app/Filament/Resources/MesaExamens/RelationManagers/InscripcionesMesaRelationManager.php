<?php

namespace App\Filament\Resources\MesaExamens\RelationManagers;

use App\Actions\Mesas\RegistrarNotaInscripcionMesaAction;
use App\Models\InscripcionMesa;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class InscripcionesMesaRelationManager extends RelationManager
{
    protected static string $relationship = 'inscripciones';

    protected static ?string $title = 'Nómina e Inscriptos a la Mesa';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('alumno'))
            ->columns([
                TextColumn::make('alumno.dni')
                    ->label('DNI')
                    ->searchable(),
                TextColumn::make('alumno.apellido')
                    ->label('Alumno')
                    ->formatStateUsing(fn (mixed $state, InscripcionMesa $record): string => "{$record->alumno->apellido}, {$record->alumno->nombre}"),
                TextColumn::make('condicion_inscripcion')
                    ->label('Condición'),
                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge(),
                TextColumn::make('nota')
                    ->label('Nota')
                    ->placeholder('-'),
                TextColumn::make('libro')
                    ->label('Libro')
                    ->placeholder('-'),
                TextColumn::make('folio')
                    ->label('Folio')
                    ->placeholder('-'),
            ])
            ->recordActions([
                Action::make('registrarNota')
                    ->label('Calificar')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->authorize(fn (): bool => Auth::user()?->can('mesas_examen.manage') ?? false)
                    ->fillForm(fn (InscripcionMesa $record): array => [
                        'estado' => $record->estado,
                        'nota' => $record->nota,
                        'libro' => $record->libro,
                        'folio' => $record->folio,
                        'observaciones' => $record->observaciones,
                    ])
                    ->schema([
                        Select::make('estado')
                            ->label('Estado')
                            ->options([
                                'inscripto' => 'Inscripto',
                                'aprobado' => 'Aprobado',
                                'aplazado' => 'Aplazado',
                                'ausente' => 'Ausente',
                            ])
                            ->required(),
                        TextInput::make('nota')
                            ->label('Nota')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(10),
                        TextInput::make('libro')
                            ->label('Libro')
                            ->maxLength(50),
                        TextInput::make('folio')
                            ->label('Folio')
                            ->maxLength(50),
                        Textarea::make('observaciones')
                            ->label('Observaciones')
                            ->maxLength(500),
                    ])
                    ->action(function (InscripcionMesa $record, array $data, RegistrarNotaInscripcionMesaAction $registrarNota): void {
                        /** @var User $actor */
                        $actor = Auth::user();

                        $registrarNota->handle(
                            inscripcionMesa: $record,
                            estado: (string) $data['estado'],
                            nota: isset($data['nota']) && $data['nota'] !== '' ? (float) $data['nota'] : null,
                            libro: $data['libro'] ?? null,
                            folio: $data['folio'] ?? null,
                            observaciones: $data['observaciones'] ?? null,
                            actor: $actor,
                        );

                        Notification::make()
                            ->title('Calificación registrada con respaldo')
                            ->success()
                            ->send();
                    }),
            ]);
    }
}
