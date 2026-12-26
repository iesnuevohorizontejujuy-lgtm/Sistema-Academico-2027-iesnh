<?php

namespace App\Filament\Resources\Alumnos\RelationManagers;

use App\Enums\Turno;
use App\Filament\Actions\VerPagosInscripcionAction;
use App\Filament\Resources\Cursos\CursoResource;
use App\Models\AlumnoCurso;
use App\Models\Curso;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

class AlumnoCursosRelationManager extends RelationManager
{
    protected static string $relationship = 'alumnoCursos';

    protected static ?string $title = 'Cursos inscriptos';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return Gate::allows('view', $ownerRecord) && Gate::allows('viewAny', Curso::class);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['alumno', 'curso']))
            ->columns([
                TextColumn::make('curso.carrera.nombre')
                    ->label('Tecnicatura')
                    ->searchable(),
                TextColumn::make('curso.modulo.nombre')
                    ->label('Año'),
                TextColumn::make('curso.nombre')
                    ->label('División')
                    ->searchable(),
                TextColumn::make('curso.turno')
                    ->label('Turno')
                    ->formatStateUsing(fn (Turno $state): string => $state->label()),
                TextColumn::make('ciclo_lectivo')
                    ->label('Ciclo lectivo')
                    ->sortable(),
                TextColumn::make('fecha_inscripcion')
                    ->label('Fecha de inscripción')
                    ->date('d/m/Y')
                    ->placeholder('Sin fecha'),
            ])
            ->recordUrl(fn (AlumnoCurso $record): ?string => $record->curso && Gate::allows('update', $record->curso)
                ? CursoResource::getUrl('edit', ['record' => $record->curso])
                : null)
            ->recordActions([
                VerPagosInscripcionAction::make(),
            ])
            ->defaultSort('ciclo_lectivo', 'desc')
            ->emptyStateHeading('Este alumno todavía no está inscripto en ningún curso');
    }
}
