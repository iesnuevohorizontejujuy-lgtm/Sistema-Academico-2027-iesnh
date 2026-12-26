<?php

namespace App\Filament\Resources\MesaExamens\Schemas;

use App\Enums\LlamadoExamen;
use App\Enums\Turno;
use App\Models\Docente;
use App\Models\Materia;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MesaExamenForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Mesa de Examen')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        Select::make('convocatoria_id')
                            ->label('Convocatoria')
                            ->relationship('convocatoria', 'nombre')
                            ->required()
                            ->searchable()
                            ->preload(),
                        Select::make('materia_id')
                            ->label('Materia')
                            ->required()
                            ->searchable()
                            ->options(fn (): array => Materia::query()
                                ->with('carrera')
                                ->where('activa', true)
                                ->orderBy('nombre')
                                ->get()
                                ->mapWithKeys(fn (Materia $m): array => [
                                    $m->id => "{$m->nombre} ({$m->carrera->nombre})",
                                ])
                                ->all()),
                        DatePicker::make('fecha')
                            ->label('Fecha')
                            ->required(),
                        TimePicker::make('hora')
                            ->label('Hora')
                            ->seconds(false),
                        DateTimePicker::make('fecha_limite_inscripcion')
                            ->label('Límite de inscripción'),
                        Select::make('llamado')
                            ->label('Llamado')
                            ->options(collect(LlamadoExamen::cases())->mapWithKeys(
                                fn (LlamadoExamen $case): array => [$case->value => $case->label()],
                            )->all())
                            ->required()
                            ->default(LlamadoExamen::PrimerLlamado->value),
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
                        Select::make('estado')
                            ->label('Estado')
                            ->options([
                                'abierta' => 'Abierta',
                                'cerrada' => 'Cerrada',
                            ])
                            ->required()
                            ->default('abierta'),
                    ]),
                Section::make('Tribunal Examinador')
                    ->columnSpanFull()
                    ->columns(3)
                    ->schema([
                        Select::make('presidente_id')
                            ->label('Presidente')
                            ->searchable()
                            ->options(fn (): array => Docente::query()
                                ->where('estado', 'activo')
                                ->orderBy('apellido')
                                ->get()
                                ->mapWithKeys(fn (Docente $d): array => [$d->id => "{$d->apellido}, {$d->nombre}"])
                                ->all()),
                        Select::make('vocal1_id')
                            ->label('Vocal 1')
                            ->searchable()
                            ->options(fn (): array => Docente::query()
                                ->where('estado', 'activo')
                                ->orderBy('apellido')
                                ->get()
                                ->mapWithKeys(fn (Docente $d): array => [$d->id => "{$d->apellido}, {$d->nombre}"])
                                ->all()),
                        Select::make('vocal2_id')
                            ->label('Vocal 2')
                            ->searchable()
                            ->options(fn (): array => Docente::query()
                                ->where('estado', 'activo')
                                ->orderBy('apellido')
                                ->get()
                                ->mapWithKeys(fn (Docente $d): array => [$d->id => "{$d->apellido}, {$d->nombre}"])
                                ->all()),
                    ]),
            ]);
    }
}
