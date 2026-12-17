<?php

namespace App\Filament\Resources\Materias\Tables;

use App\Enums\RegimenAprobacion;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class MateriasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('carrera.nombre')
                    ->label('Carrera')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('modulo.nombre')
                    ->label('Año / Módulo')
                    ->sortable(),
                TextColumn::make('nombre')
                    ->label('Materia')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('codigo')
                    ->label('Código')
                    ->placeholder('-'),
                TextColumn::make('regimen_aprobacion')
                    ->label('Aprobación')
                    ->formatStateUsing(fn (mixed $state): string => $state instanceof RegimenAprobacion ? $state->label() : (string) $state),
                IconColumn::make('es_practica_profesional')
                    ->label('Práctica Prof.')
                    ->boolean(),
                IconColumn::make('activa')
                    ->label('Activa')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('carrera_id')
                    ->label('Carrera')
                    ->relationship('carrera', 'nombre'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
