<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Docente\GuardarNotaMesaDocenteRequest;
use App\Http\Requests\Docente\GuardarNotasFinalesRequest;
use App\Http\Requests\Docente\UpdatePerfilDocenteRequest;
use App\Models\Clase;
use App\Models\Docente;
use App\Models\MesaExamen;
use App\Models\User;
use App\Services\Docente\CierreCursadaDocenteService;
use App\Services\Docente\MesaDocenteService;
use App\Services\Perfil\PerfilCooldownService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class DocenteController extends Controller
{
    /**
     * @var list<string>
     */
    private const CAMPOS_DATOS_PERSONALES = [
        'nombre',
        'apellido',
        'email',
        'telefono',
        'domicilio',
        'fecha_nacimiento',
        'titulo_academico',
    ];

    public function __construct(
        private readonly CierreCursadaDocenteService $cierreService,
        private readonly MesaDocenteService $mesaService,
        private readonly PerfilCooldownService $cooldownService,
    ) {}

    public function perfil(Request $request): JsonResponse
    {
        /** @var Docente $docente */
        $docente = $request->user()->docente()->firstOrFail();

        return response()->json($this->serializarPerfil($docente));
    }

    public function updatePerfil(UpdatePerfilDocenteRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        /** @var Docente $docente */
        $docente = $user->docente()->firstOrFail();
        $validated = $request->validated();
        $camposPersonales = Arr::except($validated, ['foto_perfil']);

        $huboCambiosPersonales = $this->cooldownService->tieneCambiosEnCampos(
            model: $docente,
            input: $camposPersonales,
            campos: self::CAMPOS_DATOS_PERSONALES,
        );

        if ($huboCambiosPersonales) {
            $this->cooldownService->assertPuedeEditar($docente->datos_personales_actualizados_at);
        }

        DB::transaction(function () use ($docente, $user, $camposPersonales, $huboCambiosPersonales, $request): void {
            if ($request->hasFile('foto_perfil')) {
                $this->cooldownService->actualizarFotoPerfil($user, $request->file('foto_perfil'));
            }

            if ($huboCambiosPersonales) {
                $docente->update([
                    ...$camposPersonales,
                    'datos_personales_actualizados_at' => now(),
                ]);

                $userUpdates = [];

                if (array_key_exists('email', $camposPersonales) && $camposPersonales['email'] !== null) {
                    $userUpdates['email'] = $camposPersonales['email'];
                }

                if (array_key_exists('nombre', $camposPersonales) || array_key_exists('apellido', $camposPersonales)) {
                    $userUpdates['name'] = "{$docente->apellido}, {$docente->nombre}";
                }

                if ($userUpdates !== []) {
                    $user->update($userUpdates);
                }
            }
        });

        $perfilActualizado = $this->serializarPerfil($docente->fresh() ?? $docente);

        return response()->json([
            'message' => 'Perfil actualizado correctamente.',
            ...$perfilActualizado,
            'docente' => $perfilActualizado,
        ]);
    }

    public function misCursos(Request $request): JsonResponse
    {
        /** @var Docente $docente */
        $docente = $request->user()->docente;
        $cicloLectivo = $request->filled('ciclo_lectivo') ? $request->integer('ciclo_lectivo') : null;

        return response()->json([
            'cursos' => $this->cierreService->misCursos($docente, $cicloLectivo),
        ]);
    }

    public function showCurso(Request $request, Clase $clase): JsonResponse
    {
        /** @var Docente $docente */
        $docente = $request->user()->docente;

        return response()->json(
            $this->cierreService->nominaClase($docente, $clase),
        );
    }

    public function guardarNotasFinales(GuardarNotasFinalesRequest $request, Clase $clase): JsonResponse
    {
        /** @var Docente $docente */
        $docente = $request->user()->docente;
        $validated = $request->validated();

        $resultado = $this->cierreService->guardarNotasFinales(
            docente: $docente,
            clase: $clase,
            registros: $validated['registros'],
            cerrarPlanilla: (bool) ($validated['cerrar_planilla'] ?? false),
            ip: $request->ip(),
        );

        return response()->json($resultado);
    }

    public function misMesas(Request $request): JsonResponse
    {
        /** @var Docente $docente */
        $docente = $request->user()->docente;

        return response()->json([
            'data' => $this->mesaService->misMesas($docente),
        ]);
    }

    public function showMesa(Request $request, MesaExamen $mesa): JsonResponse
    {
        /** @var Docente $docente */
        $docente = $request->user()->docente;

        return response()->json([
            'data' => $this->mesaService->detalleMesa($docente, $mesa),
        ]);
    }

    public function guardarNotaMesa(GuardarNotaMesaDocenteRequest $request, MesaExamen $mesa): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        /** @var Docente $docente */
        $docente = $actor->docente;
        $validated = $request->validated();

        $inscripcion = $this->mesaService->guardarNota(
            docente: $docente,
            mesa: $mesa,
            inscripcionMesaId: (int) $validated['inscripcion_mesa_id'],
            estado: $validated['estado'] ?? null,
            nota: isset($validated['nota']) ? (float) $validated['nota'] : null,
            libro: $validated['libro'] ?? null,
            folio: $validated['folio'] ?? null,
            observaciones: $validated['observaciones'] ?? null,
            actor: $actor,
            ip: $request->ip(),
        );

        return response()->json([
            'inscripcion' => [
                'id' => $inscripcion->id,
                'estado' => $inscripcion->estado,
                'nota' => $inscripcion->nota !== null ? (float) $inscripcion->nota : null,
                'libro' => $inscripcion->libro,
                'folio' => $inscripcion->folio,
                'observaciones' => $inscripcion->observaciones,
            ],
        ]);
    }

    public function cerrarMesa(Request $request, MesaExamen $mesa): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        /** @var Docente $docente */
        $docente = $actor->docente;

        $resultado = $this->mesaService->cerrarMesa(
            docente: $docente,
            mesa: $mesa,
            actor: $actor,
            ip: $request->ip(),
        );

        return response()->json([
            'message' => 'Mesa de examen cerrada y actas consolidadas correctamente.',
            ...$resultado,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializarPerfil(Docente $docente): array
    {
        $docente->loadMissing('user');
        $cooldown = $this->cooldownService->estado($docente->datos_personales_actualizados_at);

        return [
            'id' => $docente->id,
            'userName' => $docente->user?->userName,
            'dni' => $docente->dni,
            'cuil' => $docente->cuil,
            'apellido' => $docente->apellido,
            'nombre' => $docente->nombre,
            'email' => $docente->email,
            'foto_perfil' => $this->cooldownService->urlFotoPerfil($docente->user),
            'telefono' => $docente->telefono,
            'domicilio' => $docente->domicilio,
            'fecha_nacimiento' => $docente->fecha_nacimiento?->toDateString(),
            'titulo_academico' => $docente->titulo_academico,
            'estado' => $docente->estado,
            'datos_personales_actualizados_at' => $docente->datos_personales_actualizados_at?->toIso8601String(),
            'puede_editar_datos_personales' => $cooldown['puede_editar_datos_personales'],
            'proxima_edicion_datos_personales' => $cooldown['proxima_edicion_datos_personales'],
        ];
    }
}
