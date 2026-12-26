<?php

namespace App\Filament\Resources\ConvocatoriaExamens\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ConvocatoriaExamenForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Configuración de Convocatoria')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        TextInput::make('nombre')
                            ->label('Nombre de convocatoria')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        DateTimePicker::make('fecha_inicio')
                            ->label('Apertura')
                            ->required(),
                        DateTimePicker::make('fecha_fin')
                            ->label('Cierre')
                            ->required(),
                        Select::make('modo_cobro')
                            ->label('Modo de cobro')
                            ->options([
                                'fijo_ficha' => 'Monto fijo por convocatoria / ficha',
                                'por_mesa' => 'Monto por cada mesa',
                            ])
                            ->required()
                            ->default('fijo_ficha'),
                        TextInput::make('monto')
                            ->label('Arancel (ARS)')
                            ->numeric()
                            ->required()
                            ->default(5000)
                            ->minValue(0),
                        Select::make('cantidad_llamados')
                            ->label('Cantidad de llamados')
                            ->options([
                                1 => '1 Llamado',
                                2 => '2 Llamados',
                            ])
                            ->required()
                            ->default(2),
                        TextInput::make('max_materias_por_ficha')
                            ->label('Máximo de materias por ficha')
                            ->numeric()
                            ->required()
                            ->default(8)
                            ->minValue(1)
                            ->maxValue(20),
                        Toggle::make('permite_multiples_llamados_misma_materia')
                            ->label('Permitir 1er y 2do llamado de la misma materia')
                            ->default(false),
                        Toggle::make('permite_libre_sin_cursada')
                            ->label('Permitir libre sin cursada previa')
                            ->default(false),
                        Toggle::make('habilitado')
                            ->label('Convocatoria habilitada')
                            ->default(false),
                        Textarea::make('mensaje')
                            ->label('Mensaje informativo')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
