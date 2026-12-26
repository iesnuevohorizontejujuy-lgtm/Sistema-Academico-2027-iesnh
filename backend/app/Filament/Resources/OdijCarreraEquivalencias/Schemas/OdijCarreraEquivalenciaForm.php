<?php

namespace App\Filament\Resources\OdijCarreraEquivalencias\Schemas;

use App\Models\PlanEstudio;
use App\Support\AsocodijNombreNormalizer;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class OdijCarreraEquivalenciaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Mapeo de Carrera y Plan ODIJ')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        Select::make('carrera_id')
                            ->label('Carrera interna')
                            ->relationship('carrera', 'nombre')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->live()
                            ->afterStateUpdated(fn (Set $set): mixed => $set('plan_estudio_id', null)),
                        Select::make('plan_estudio_id')
                            ->label('Plan de estudio asignado')
                            ->required()
                            ->searchable()
                            ->options(function (Get $get): array {
                                $carreraId = $get('carrera_id');

                                if (blank($carreraId)) {
                                    return [];
                                }

                                return PlanEstudio::query()
                                    ->where('carrera_id', $carreraId)
                                    ->orderByDesc('activo')
                                    ->orderByDesc('id')
                                    ->pluck('nombre', 'id')
                                    ->all();
                            }),
                        TextInput::make('codigo_externo')
                            ->label('Código / ID externo ODIJ')
                            ->maxLength(50),
                        TextInput::make('nombre_externo')
                            ->label('Nombre exacto en ODIJ')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (?string $state, Set $set): void {
                                if (filled($state)) {
                                    $set('clave_externa', AsocodijNombreNormalizer::carrera($state));
                                }
                            }),
                        TextInput::make('clave_externa')
                            ->label('Clave normalizada')
                            ->required()
                            ->maxLength(190),
                        TextInput::make('periodo_desde')
                            ->label('Período desde')
                            ->numeric()
                            ->required()
                            ->default(2024)
                            ->minValue(2020)
                            ->maxValue(2100),
                        TextInput::make('periodo_hasta')
                            ->label('Período hasta')
                            ->numeric()
                            ->required()
                            ->default(2030)
                            ->minValue(2020)
                            ->maxValue(2100),
                        Toggle::make('activa')
                            ->label('Equivalencia activa')
                            ->default(true),
                        Textarea::make('observaciones')
                            ->label('Observaciones')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
