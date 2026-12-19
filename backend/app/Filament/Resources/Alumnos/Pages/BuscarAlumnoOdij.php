<?php

namespace App\Filament\Resources\Alumnos\Pages;

use App\Filament\Resources\Alumnos\AlumnoResource;
use App\Models\Alumno;
use App\Services\External\AsocodijAlumnosClient;
use App\Support\AsocodijNombreNormalizer;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Throwable;

class BuscarAlumnoOdij extends Page
{
    protected static string $resource = AlumnoResource::class;

    protected static ?string $title = 'Buscar alumnos en ODIJ';

    protected string $view = 'filament.resources.alumnos.pages.buscar-alumno-odij';

    public function getHeading(): ?string
    {
        return null;
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    public string $termino = '';

    #[Locked]
    public string $terminoBuscado = '';

    #[Locked]
    public string $terminoConsultaOdij = '';

    #[Locked]
    public int $pagina = 1;

    #[Locked]
    public int $ultimaPagina = 1;

    #[Locked]
    public ?int $total = null;

    #[Locked]
    public bool $consultado = false;

    #[Locked]
    public ?string $errorConsulta = null;

    /** @var array<int, array{dni: string, nombre: string, inscripciones: array<int, array{carrera: string, curso: string, periodo: string}>, alumno_id: int|null}> */
    #[Locked]
    public array $resultados = [];

    public static function canAccess(array $parameters = []): bool
    {
        return parent::canAccess($parameters)
            && Gate::allows('viewAny', Alumno::class)
            && (Auth::user()?->can('integraciones.odij.sync') ?? false);
    }

    public function mount(AsocodijAlumnosClient $client): void
    {
        abort_unless(static::canAccess(), 403);

        $this->consultarPagina($client, 1);
    }

    public function buscar(AsocodijAlumnosClient $client): void
    {
        abort_unless(static::canAccess(), 403);

        $this->termino = trim($this->termino);
        $datos = $this->validate([
            'termino' => ['required', 'string', 'min:2', 'max:255'],
        ], [
            'termino.required' => 'Ingresá un término para buscar.',
            'termino.min' => 'Ingresá al menos dos caracteres.',
        ]);

        $this->terminoBuscado = $datos['termino'];
        $this->terminoConsultaOdij = $this->terminoBuscado;
        $this->consultarPagina($client, 1);
    }

    public function cambiarPagina(int $pagina, AsocodijAlumnosClient $client): void
    {
        abort_unless(static::canAccess(), 403);

        if (! $this->consultado || $pagina < 1 || $pagina > $this->ultimaPagina) {
            return;
        }

        $this->consultarPagina($client, $pagina);
    }

    private function consultarPagina(AsocodijAlumnosClient $client, int $pagina): void
    {
        try {
            $respuesta = $client->fetchAlumnosPage($pagina, ['search' => $this->terminoConsultaOdij]);

            if ($pagina === 1 && $this->terminoBuscado !== '' && $respuesta['data'] === [] && $this->terminoConsultaOdij === $this->terminoBuscado) {
                $palabras = preg_split('/\s+/u', $this->terminoBuscado, -1, PREG_SPLIT_NO_EMPTY);
                $ultimoTermino = count($palabras) > 1 ? end($palabras) : null;

                if ($ultimoTermino !== null && mb_strlen($ultimoTermino) >= 2) {
                    $respuesta = $client->fetchAlumnosPage(1, ['search' => $ultimoTermino]);
                    $this->terminoConsultaOdij = $ultimoTermino;
                }
            }

            $dnis = collect($respuesta['data'])
                ->map(fn (array $item): string => AsocodijNombreNormalizer::dni((string) ($item['dni'] ?? '')))
                ->filter()
                ->unique()
                ->values();
            $alumnosLocales = Alumno::query()->whereIn('dni', $dnis)->pluck('id', 'dni');

            $this->resultados = collect($respuesta['data'])->map(function (array $item) use ($alumnosLocales): array {
                $dni = AsocodijNombreNormalizer::dni((string) ($item['dni'] ?? ''));

                return [
                    'dni' => $dni,
                    'nombre' => (string) ($item['nombre_completo'] ?? ''),
                    'alumno_id' => $alumnosLocales->get($dni),
                    'inscripciones' => collect((array) ($item['inscripciones'] ?? []))
                        ->filter(fn (mixed $inscripcion): bool => is_array($inscripcion))
                        ->map(fn (array $inscripcion): array => [
                            'carrera' => (string) ($inscripcion['carrera'] ?? ''),
                            'curso' => (string) ($inscripcion['curso'] ?? ''),
                            'periodo' => (string) ($inscripcion['periodo'] ?? ''),
                        ])->values()->all(),
                ];
            })->all();
            $this->pagina = $respuesta['current_page'];
            $this->ultimaPagina = $respuesta['last_page'];
            $this->total = $respuesta['total'];
            $this->errorConsulta = null;
        } catch (Throwable) {
            $this->resultados = [];
            $this->pagina = 1;
            $this->ultimaPagina = 1;
            $this->total = null;
            $this->errorConsulta = 'No se pudo consultar ODIJ. Comprobá la conexión y volvé a intentarlo.';
        }

        $this->consultado = true;
    }
}
