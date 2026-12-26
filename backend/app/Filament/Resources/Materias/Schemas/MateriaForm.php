<?php

namespace App\Filament\Resources\Materias\Schemas;

use App\Enums\RegimenAprobacion;
use App\Enums\RegimenMateria;
use App\Models\Modulo;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class MateriaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Ubicación Curricular')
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
                    ]),
                Section::make('Definición de la Materia')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        TextInput::make('nombre')
                            ->label('Nombre')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('codigo')
                            ->label('Código')
                            ->maxLength(50),
                        TextInput::make('anio')
                            ->label('Año')
                            ->numeric()
                            ->required()
                            ->default(1)
                            ->minValue(1)
                            ->maxValue(6),
                        TextInput::make('orden')
                            ->label('Orden en plan')
                            ->numeric()
                            ->default(0)
                            ->minValue(0),
                        Select::make('regimen')
                            ->label('Régimen de cursada')
                            ->options(collect(RegimenMateria::cases())->mapWithKeys(
                                fn (RegimenMateria $case): array => [$case->value => $case->label()],
                            )->all())
                            ->required()
                            ->default(RegimenMateria::Anual->value),
                        Select::make('regimen_aprobacion')
                            ->label('Régimen de aprobación')
                            ->options(collect(RegimenAprobacion::cases())->mapWithKeys(
                                fn (RegimenAprobacion $case): array => [$case->value => $case->label()],
                            )->all())
                            ->required()
                            ->default(RegimenAprobacion::PromocionExamenFinal->value),
                        TextInput::make('horas_catedra')
                            ->label('Horas cátedra')
                            ->numeric()
                            ->minValue(0),
                        TextInput::make('horas_totales')
                            ->label('Horas totales')
                            ->numeric()
                            ->minValue(0),
                        Toggle::make('es_practica_profesional')
                            ->label('Es Práctica Profesional')
                            ->default(false),
                        Toggle::make('activa')
                            ->label('Materia activa')
                            ->default(true),
                    ]),
            ]);
    }
}
