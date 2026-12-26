<?php

namespace App\Filament\Resources\TipoTramites\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TipoTramiteForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Configuración del Trámite')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        TextInput::make('codigo')
                            ->label('Código')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(60),
                        TextInput::make('nombre')
                            ->label('Nombre')
                            ->required()
                            ->maxLength(150),
                        Textarea::make('descripcion')
                            ->label('Descripción')
                            ->columnSpanFull()
                            ->maxLength(1000),
                        Toggle::make('requiere_pago')
                            ->label('Requiere pago en Mercado Pago'),
                        TextInput::make('monto')
                            ->label('Arancel (ARS)')
                            ->numeric()
                            ->default(0)
                            ->minValue(0),
                        Toggle::make('requiere_legajo_completo')
                            ->label('Exige legajo documental completo'),
                        Toggle::make('requiere_plan_completo')
                            ->label('Exige 100% del plan aprobado'),
                        Toggle::make('activo')
                            ->label('Activo')
                            ->default(true),
                    ]),
            ]);
    }
}
