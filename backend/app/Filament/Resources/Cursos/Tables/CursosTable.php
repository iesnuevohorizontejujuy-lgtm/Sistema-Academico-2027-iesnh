<?php

namespace App\Filament\Resources\Cursos\Tables;

use App\Enums\Turno;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CursosTable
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
                    ->label('Año')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('ciclo_lectivo')
                    ->label('Ciclo')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('nombre')
                    ->label('División')
                    ->searchable(),
                TextColumn::make('turno')
                    ->label('Turno')
                    ->formatStateUsing(fn (mixed $state): string => $state instanceof Turno ? $state->label() : (string) $state),
                TextColumn::make('alumno_cursos_count')
                    ->label('Inscriptos')
                    ->counts('alumnoCursos')
                    ->sortable(),
                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'activo' ? 'success' : 'gray'),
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
