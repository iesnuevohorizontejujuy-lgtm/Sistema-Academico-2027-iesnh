<?php

namespace App\Filament\Resources\Cursos\Schemas;

use App\Enums\Turno;
use App\Models\Modulo;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class CursoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos del Curso')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        Select::make('carrera_id')
                            ->label('Carrera')
                            ->relationship('carrera', 'nombre')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->live()
                            ->afterStateUpdated(fn (Set $set): mixed => $set('modulo_id', null)),
                        Select::make('modulo_id')
                            ->label('Plan / Año (Módulo)')
                            ->required()
                            ->searchable()
                            ->options(function (Get $get): array {
                                $carreraId = $get('carrera_id');

                                if (blank($carreraId)) {
                                    return [];
                                }

                                return Modulo::query()
                                    ->with('planEstudio')
                                    ->whereHas('planEstudio', fn ($query) => $query->where('carrera_id', $carreraId))
                                    ->orderBy('orden')
                                    ->get()
                                    ->mapWithKeys(fn (Modulo $modulo): array => [
                                        $modulo->id => "{$modulo->planEstudio->nombre} — {$modulo->nombre}",
                                    ])
                                    ->all();
                            }),
                        TextInput::make('ciclo_lectivo')
                            ->label('Ciclo lectivo')
                            ->numeric()
                            ->required()
                            ->default((int) date('Y'))
                            ->minValue(2020)
                            ->maxValue(2100),
                        TextInput::make('nombre')
                            ->label('División')
                            ->required()
                            ->default('1º División')
                            ->maxLength(80),
                        Select::make('turno')
                            ->label('Turno')
                            ->options(collect(Turno::cases())->mapWithKeys(
                                fn (Turno $case): array => [$case->value => $case->label()],
                            )->all())
                            ->required()
                            ->default(Turno::Tarde->value),
                        Select::make('estado')
                            ->label('Estado')
                            ->options([
                                'activo' => 'Activo',
                                'finalizado' => 'Finalizado',
                            ])
                            ->required()
                            ->default('activo'),
                    ]),
            ]);
    }
}
