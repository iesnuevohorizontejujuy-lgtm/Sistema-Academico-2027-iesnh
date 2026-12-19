<?php

namespace App\Filament\Resources\Alumnos\RelationManagers;

use App\Models\Cursada;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

class HistoriaAcademicaRelationManager extends RelationManager
{
    protected static string $relationship = 'cursadas';

    protected static ?string $title = 'Historia académica';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return Gate::allows('view', $ownerRecord) && Gate::allows('viewAny', Cursada::class);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['clase.materia', 'clase.curso.carrera']))
            ->columns([
                TextColumn::make('clase.curso.carrera.nombre')->label('Carrera')->searchable(),
                TextColumn::make('clase.curso.nombre')->label('Curso')->searchable(),
                TextColumn::make('clase.materia.nombre')->label('Materia')->searchable(),
                TextColumn::make('ciclo_lectivo')->label('Ciclo lectivo')->sortable(),
                TextColumn::make('modalidad')->label('Modalidad'),
                TextColumn::make('estado')->label('Estado')->badge(),
                TextColumn::make('nota_final')->label('Nota final')->placeholder('-'),
                TextColumn::make('fecha_nota_final')->label('Fecha de nota')->date('d/m/Y')->sortable()->placeholder('-'),
                TextColumn::make('vencimiento_regularidad')->label('Vencimiento regularidad')->date('d/m/Y')->placeholder('-'),
                TextColumn::make('cerrada_at')->label('Cierre')->dateTime('d/m/Y H:i')->placeholder('Abierta'),
            ])
            ->defaultSort('ciclo_lectivo', 'desc')
            ->emptyStateHeading('Este alumno todavía no tiene cursadas registradas');
    }
}
