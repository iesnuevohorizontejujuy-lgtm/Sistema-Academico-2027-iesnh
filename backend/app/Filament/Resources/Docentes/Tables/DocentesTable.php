<?php

namespace App\Filament\Resources\Docentes\Tables;

use App\Filament\Actions\SgaAccountActions;
use App\Models\Docente;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class DocentesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('dni')
                    ->label('DNI')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('apellido')
                    ->label('Docente')
                    ->formatStateUsing(fn (mixed $state, Docente $record): string => "{$record->apellido}, {$record->nombre}")
                    ->searchable(['apellido', 'nombre'])
                    ->sortable(),
                TextColumn::make('email')
                    ->label('Email')
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('telefono')
                    ->label('Teléfono')
                    ->placeholder('-'),
                TextColumn::make('clases_count')
                    ->label('Clases')
                    ->sortable(),
                SgaAccountActions::columnaCuenta(),
                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'activo' => 'success',
                        'licencia' => 'warning',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('estado')
                    ->label('Estado')
                    ->options([
                        'activo' => 'Activo',
                        'licencia' => 'En Licencia',
                        'inactivo' => 'Inactivo',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
                SgaAccountActions::generarCuenta(),
                SgaAccountActions::blanquearClave(),
            ]);
    }
}
