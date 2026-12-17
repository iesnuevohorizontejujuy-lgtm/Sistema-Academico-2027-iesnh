<?php

namespace App\Filament\Resources\PeriodoInscripcionMaterias\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class PeriodoInscripcionMateriasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nombre')
                    ->label('Período')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('ciclo_lectivo')
                    ->label('Ciclo')
                    ->sortable(),
                TextColumn::make('fecha_inicio')
                    ->label('Apertura')
                    ->dateTime('d/m/Y H:i'),
                TextColumn::make('fecha_fin')
                    ->label('Cierre')
                    ->dateTime('d/m/Y H:i'),
                TextColumn::make('modo_cobro')
                    ->label('Modo'),
                TextColumn::make('monto')
                    ->label('Arancel')
                    ->money('ARS'),
                IconColumn::make('activo')
                    ->label('Activo')
                    ->boolean(),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
