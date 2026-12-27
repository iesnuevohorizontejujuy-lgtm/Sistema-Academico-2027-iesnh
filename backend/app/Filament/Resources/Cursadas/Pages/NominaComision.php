<?php

namespace App\Filament\Resources\Cursadas\Pages;

use App\Filament\Resources\Cursadas\CursadaResource;
use App\Filament\Resources\Cursadas\Tables\CursadasTable;
use App\Models\Clase;
use App\Models\Cursada;
use Filament\Resources\Pages\Page;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;

class NominaComision extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string $resource = CursadaResource::class;

    protected string $view = 'filament.resources.cursadas.pages.nomina-comision';

    #[Locked]
    public int $comision;

    public function mount(int $comision): void
    {
        Gate::authorize('viewAny', Cursada::class);
        $this->comision = Clase::query()->findOrFail($comision)->id;
    }

    #[Computed]
    public function detalleComision(): Clase
    {
        return Clase::query()
            ->with(['materia', 'curso.carrera', 'curso.modulo', 'docente'])
            ->withCount('cursadas')
            ->findOrFail($this->comision);
    }

    public function getTitle(): string
    {
        return $this->detalleComision->materia->nombre;
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    public function getHeading(): ?string
    {
        return null;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Cursada::query()->where('clase_id', $this->comision)->with(['alumno', 'clase.materia', 'clase.curso.modulo']))
            ->heading('Alumnos inscriptos')
            ->searchPlaceholder('Buscar alumno o DNI')
            ->columns([
                TextColumn::make('alumno.apellido')
                    ->label('Alumno')
                    ->formatStateUsing(fn (mixed $state, Cursada $record): string => "{$record->alumno->apellido}, {$record->alumno->nombre}")
                    ->searchable(['apellido', 'nombre'])
                    ->sortable(),
                TextColumn::make('alumno.dni')->label('DNI')->searchable()->sortable(),
                TextColumn::make('estado')->label('Estado')->badge()
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                    ->color(fn (string $state): string => match ($state) {
                        'cursando' => 'info',
                        'regularizado' => 'warning',
                        'promocionado', 'equivalencia' => 'success',
                        'libre' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('nota_final')->label('Nota final')->placeholder('—')->sortable(),
                TextColumn::make('fecha_nota_final')->label('Fecha')->date('d/m/Y')->placeholder('—')->sortable(),
            ])
            ->filters([
                SelectFilter::make('estado')->label('Estado')->options([
                    'cursando' => 'Cursando',
                    'regularizado' => 'Regularizado',
                    'promocionado' => 'Promocionado',
                    'libre' => 'Libre',
                    'ausente' => 'Ausente',
                    'equivalencia' => 'Equivalencia',
                ]),
            ])
            ->recordActions([CursadasTable::rectificarCursadaAction()])
            ->recordAction(fn (Cursada $record): ?string => Gate::allows('update', $record) ? 'rectificarCursada' : null)
            ->recordClasses(fn (Cursada $record): ?string => Gate::allows('update', $record) ? 'nomina-comision__fila-editable' : null)
            ->defaultSort('alumno.apellido')
            ->emptyStateHeading('Esta comisión todavía no tiene alumnos inscriptos');
    }
}
