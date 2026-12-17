<?php

namespace App\Filament\Resources\OdijCarreraEquivalencias\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OdijCarreraEquivalenciasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('codigo_externo')
                    ->label('Cód. ODIJ')
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('nombre_externo')
                    ->label('Nombre ODIJ')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('carrera.nombre')
                    ->label('Carrera interna')
                    ->searchable(),
                TextColumn::make('planEstudio.nombre')
                    ->label('Plan de estudio'),
                TextColumn::make('periodo_desde')
                    ->label('Desde'),
                TextColumn::make('periodo_hasta')
                    ->label('Hasta'),
                IconColumn::make('activa')
                    ->label('Activa')
                    ->boolean(),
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
