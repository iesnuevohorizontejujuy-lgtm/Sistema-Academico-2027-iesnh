<?php

namespace App\Filament\Resources\PeriodoInscripcionMaterias\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PeriodoInscripcionMateriaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Configuración del Período')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        TextInput::make('nombre')
                            ->label('Nombre del período')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('ciclo_lectivo')
                            ->label('Ciclo lectivo')
                            ->numeric()
                            ->required()
                            ->default((int) date('Y') + 1)
                            ->minValue(2024)
                            ->maxValue(2100),
                        DateTimePicker::make('fecha_inicio')
                            ->label('Fecha de apertura')
                            ->required(),
                        DateTimePicker::make('fecha_fin')
                            ->label('Fecha de cierre')
                            ->required(),
                        Select::make('modo_cobro')
                            ->label('Modo de cobro')
                            ->options([
                                'fijo_periodo' => 'Monto fijo por período',
                                'por_materia' => 'Monto por cada materia',
                            ])
                            ->required()
                            ->default('fijo_periodo'),
                        TextInput::make('monto')
                            ->label('Arancel (ARS)')
                            ->numeric()
                            ->required()
                            ->default(0)
                            ->minValue(0),
                        Toggle::make('exime_si_matricula_externa')
                            ->label('Eximir si ya pagó matrícula en ODIJ')
                            ->default(false),
                        Toggle::make('activo')
                            ->label('Período habilitado')
                            ->default(true),
                    ]),
            ]);
    }
}
