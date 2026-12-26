<?php

namespace App\Filament\Resources\Docentes\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DocenteForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos del Docente')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        TextInput::make('dni')
                            ->label('DNI')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(20),
                        TextInput::make('cuil')
                            ->label('CUIL')
                            ->maxLength(20),
                        TextInput::make('apellido')
                            ->label('Apellido')
                            ->required()
                            ->maxLength(150),
                        TextInput::make('nombre')
                            ->label('Nombre')
                            ->required()
                            ->maxLength(150),
                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        TextInput::make('telefono')
                            ->label('Teléfono')
                            ->maxLength(60),
                        Select::make('estado')
                            ->label('Estado')
                            ->options([
                                'activo' => 'Activo',
                                'licencia' => 'En Licencia',
                                'inactivo' => 'Inactivo',
                            ])
                            ->default('activo')
                            ->required(),
                        Select::make('user_id')
                            ->label('Usuario de Acceso')
                            ->relationship('user', 'userName')
                            ->searchable()
                            ->visibleOn('edit')
                            ->preload(),
                    ]),
            ]);
    }
}
