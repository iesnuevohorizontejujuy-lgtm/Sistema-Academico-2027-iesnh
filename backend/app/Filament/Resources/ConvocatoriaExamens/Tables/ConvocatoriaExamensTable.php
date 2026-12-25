<?php

namespace App\Filament\Resources\ConvocatoriaExamens\Tables;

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

class ConvocatoriaExamensTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nombre')
                    ->label('Convocatoria')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('fecha_inicio')
                    ->label('Apertura')
                    ->dateTime('d/m/Y H:i'),
                TextColumn::make('fecha_fin')
                    ->label('Cierre')
                    ->dateTime('d/m/Y H:i'),
                TextColumn::make('modo_cobro')
                    ->label('Modo')
                    ->formatStateUsing(fn (?string $state): string => $state === 'por_mesa' ? 'Por mesa' : 'Fijo por ficha'),
                TextColumn::make('monto')
                    ->label('Arancel')
                    ->money('ARS'),
                TextColumn::make('max_materias_por_ficha')
                    ->label('Máx. materias'),
                TextColumn::make('cantidad_llamados')
                    ->label('Llamados'),
                IconColumn::make('habilitado')
                    ->label('Habilitada')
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
