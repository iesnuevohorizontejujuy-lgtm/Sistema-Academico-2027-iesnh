<?php

namespace App\Filament\Resources\TipoTramites\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TipoTramitesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('codigo')
                    ->label('Código')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('nombre')
                    ->label('Nombre')
                    ->searchable(),
                IconColumn::make('requiere_pago')
                    ->label('Arancelado')
                    ->boolean(),
                TextColumn::make('monto')
                    ->label('Monto')
                    ->money('ARS'),
                IconColumn::make('requiere_legajo_completo')
                    ->label('Legajo Completo')
                    ->boolean(),
                IconColumn::make('requiere_plan_completo')
                    ->label('Plan Completo')
                    ->boolean(),
                IconColumn::make('activo')
                    ->label('Activo')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
