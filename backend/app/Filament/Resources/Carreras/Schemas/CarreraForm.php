<?php

namespace App\Filament\Resources\Carreras\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CarreraForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos de la Carrera')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        TextInput::make('odij_id')
                            ->label('ID ODIJ')
                            ->numeric()
                            ->unique(ignoreRecord: true),
                        TextInput::make('resolucion')
                            ->label('Resolución')
                            ->maxLength(100),
                        TextInput::make('nombre')
                            ->label('Nombre de la carrera')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Toggle::make('activa')
                            ->label('Carrera activa')
                            ->default(true),
                    ]),
            ]);
    }
}
