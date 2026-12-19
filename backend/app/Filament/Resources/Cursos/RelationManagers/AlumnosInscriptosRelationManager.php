<?php

namespace App\Filament\Resources\Cursos\RelationManagers;

use App\Filament\Actions\VerPagosInscripcionAction;
use App\Models\Alumno;
use App\Models\AlumnoCurso;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

class AlumnosInscriptosRelationManager extends RelationManager
{
    protected static string $relationship = 'alumnoCursos';

    protected static ?string $title = 'Alumnos inscriptos';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return Gate::allows('view', $ownerRecord) && Gate::allows('viewAny', Alumno::class);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query): Builder {
                Gate::authorize('view', $this->getOwnerRecord());
                Gate::authorize('viewAny', Alumno::class);

                return $query;
            })
            ->columns([
                TextColumn::make('alumno.dni')
                    ->label('DNI')
                    ->searchable(),
                TextColumn::make('alumno.apellido')
                    ->label('Apellido')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('alumno.nombre')
                    ->label('Nombre')
                    ->searchable(),
                TextColumn::make('nro_ficha')
                    ->label('N.º de ficha')
                    ->placeholder('Sin ficha'),
                TextColumn::make('fecha_inscripcion')
                    ->label('Fecha de inscripción')
                    ->date('d/m/Y')
                    ->placeholder('Sin fecha'),
                TextColumn::make('matricula_pagada')
                    ->label('Matrícula')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Pagada' : 'Impaga')
                    ->color(fn (bool $state): string => $state ? 'success' : 'warning'),
                TextColumn::make('cuotas_odij')
                    ->label('Cuotas pagadas')
                    ->state(function (AlumnoCurso $record): ?string {
                        $cuotas = $record->cuotas_odij;

                        if (empty($cuotas)) {
                            return null;
                        }

                        $pagadas = count(array_filter($cuotas, fn (mixed $pagada): bool => $pagada === true));

                        return $pagadas.' de '.count($cuotas);
                    })
                    ->placeholder('Sin datos'),
            ])
            ->recordActions([
                VerPagosInscripcionAction::make(),
            ])
            ->defaultSort('alumno.apellido')
            ->emptyStateHeading('Este curso todavía no tiene alumnos inscriptos');
    }
}
