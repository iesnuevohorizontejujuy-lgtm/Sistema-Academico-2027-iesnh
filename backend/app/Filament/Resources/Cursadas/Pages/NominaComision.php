<?php

namespace App\Filament\Resources\Cursadas\Pages;

use App\Filament\Resources\Cursadas\CursadaResource;
use App\Filament\Resources\Cursadas\Tables\CursadasTable;
use App\Models\Clase;
use App\Models\Cursada;
use Filament\Resources\Pages\Page;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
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

    public function getTitle(): string
    {
        $clase = Clase::query()->with(['materia', 'curso.modulo'])->findOrFail($this->comision);
        $turno = $clase->curso->turno->label();

        return "{$clase->materia->nombre} — {$clase->curso->modulo->nombre} · {$clase->curso->nombre} · {$turno} · {$clase->curso->ciclo_lectivo}";
    }

    public function table(Table $table): Table
    {
        return CursadasTable::configure($table)
            ->query(Cursada::query()->where('clase_id', $this->comision)->with(['alumno', 'clase.materia', 'clase.curso.modulo']))
            ->emptyStateHeading('Esta comisión todavía no tiene alumnos inscriptos');
    }
}
