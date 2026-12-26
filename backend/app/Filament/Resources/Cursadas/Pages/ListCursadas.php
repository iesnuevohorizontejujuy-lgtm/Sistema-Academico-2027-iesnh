<?php

namespace App\Filament\Resources\Cursadas\Pages;

use App\Enums\Turno;
use App\Filament\Resources\Cursadas\CursadaResource;
use App\Models\Carrera;
use App\Models\Clase;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ListCursadas extends ListRecords
{
    protected static string $resource = CursadaResource::class;

    public function table(Table $table): Table
    {
        return $table
            ->query(Clase::query()->with(['materia', 'curso.carrera', 'curso.modulo', 'docente'])->withCount('cursadas'))
            ->columns([
                TextColumn::make('materia.nombre')->label('Materia')->searchable()->sortable(),
                TextColumn::make('curso.carrera.nombre')->label('Carrera')->searchable(),
                TextColumn::make('curso.modulo.nombre')->label('Año')->searchable(),
                TextColumn::make('curso.nombre')->label('División')->searchable(),
                TextColumn::make('curso.turno')->label('Turno')
                    ->formatStateUsing(fn (mixed $state): string => $state instanceof Turno ? $state->label() : (string) $state),
                TextColumn::make('curso.ciclo_lectivo')->label('Ciclo lectivo')->searchable()->sortable(),
                TextColumn::make('docente.apellido')->label('Docente')
                    ->formatStateUsing(fn (mixed $state, Clase $record): string => $record->docente ? "{$record->docente->apellido}, {$record->docente->nombre}" : 'Sin asignar'),
                TextColumn::make('cursadas_count')->label('Alumnos inscriptos')->sortable(),
            ])
            ->filters([
                SelectFilter::make('carrera_id')
                    ->label('Carrera')
                    ->options(fn (): array => Carrera::query()->orderBy('nombre')->pluck('nombre', 'id')->all())
                    ->searchable()
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['value'] ?? null, fn (Builder $query, $carreraId): Builder => $query
                            ->whereHas('curso', fn (Builder $query): Builder => $query->where('carrera_id', $carreraId)))),

            ])
            ->recordActions([])
            ->recordUrl(fn (Clase $record): string => CursadaResource::getUrl('nomina', ['comision' => $record->getKey()]))
            ->defaultSort('curso.ciclo_lectivo', 'desc')
            ->emptyStateHeading('No hay comisiones registradas');
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
