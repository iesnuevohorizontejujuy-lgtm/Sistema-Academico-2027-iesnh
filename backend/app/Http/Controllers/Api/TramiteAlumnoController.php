<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoTramiteAcademico;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tramite\CrearTramiteRequest;
use App\Http\Requests\Tramite\SubsanarTramiteRequest;
use App\Models\Alumno;
use App\Models\Carrera;
use App\Models\TipoTramite;
use App\Models\TramiteAcademico;
use App\Services\Tramites\TramiteAcademicoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class TramiteAlumnoController extends Controller
{
    public function __construct(
        private readonly TramiteAcademicoService $tramiteService,
    ) {}

    public function tipos(): JsonResponse
    {
        $tipos = TipoTramite::query()
            ->where('activo', true)
            ->orderBy('id')
            ->get([
                'id',
                'codigo',
                'nombre',
                'descripcion',
                'requiere_pago',
                'monto',
                'requiere_legajo_completo',
                'requiere_plan_completo',
                'campos_extra_schema',
            ]);

        return response()->json([
            'data' => $tipos,
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        /** @var Alumno $alumno */
        $alumno = $request->user()->alumno;

        $tramites = $alumno->tramites()
            ->with(['tipoTramite', 'carrera', 'planEstudio', 'eventos.actor:id,name'])
            ->orderByDesc('id')
            ->get()
            ->map(fn (TramiteAcademico $tramite): array => $this->serializar($tramite))
            ->values()
            ->all();

        return response()->json([
            'data' => $tramites,
        ]);
    }

    public function store(CrearTramiteRequest $request): JsonResponse
    {
        /** @var Alumno $alumno */
        $alumno = $request->user()->alumno;
        $validated = $request->validated();

        /** @var TipoTramite $tipoTramite */
        $tipoTramite = isset($validated['tipo_tramite_id'])
            ? TipoTramite::query()->findOrFail((int) $validated['tipo_tramite_id'])
            : TipoTramite::query()->where('codigo', (string) $validated['codigo'])->firstOrFail();

        /** @var Carrera $carrera */
        $carrera = Carrera::query()->findOrFail((int) $validated['carrera_id']);

        $tramite = $this->tramiteService->solicitar(
            alumno: $alumno,
            tipoTramite: $tipoTramite,
            carrera: $carrera,
            datosSolicitud: (array) ($validated['datos_solicitud'] ?? []),
            baseUrl: $request->getSchemeAndHttpHost(),
        );

        return response()->json([
            'data' => $this->serializar($tramite),
        ], 201);
    }

    public function show(Request $request, string $publicToken): JsonResponse
    {
        /** @var Alumno $alumno */
        $alumno = $request->user()->alumno;

        /** @var TramiteAcademico|null $tramite */
        $tramite = TramiteAcademico::query()
            ->where('public_token', $publicToken)
            ->where('alumno_id', $alumno->id)
            ->with(['tipoTramite', 'carrera', 'planEstudio', 'eventos.actor:id,name'])
            ->first();

        abort_if($tramite === null, 404);

        return response()->json([
            'data' => $this->serializar($tramite),
        ]);
    }

    public function subsanar(SubsanarTramiteRequest $request, string $publicToken): JsonResponse
    {
        /** @var Alumno $alumno */
        $alumno = $request->user()->alumno;

        /** @var TramiteAcademico|null $tramite */
        $tramite = TramiteAcademico::query()
            ->where('public_token', $publicToken)
            ->where('alumno_id', $alumno->id)
            ->first();

        abort_if($tramite === null, 404);

        $validated = $request->validated();

        $actualizado = $this->tramiteService->subsanar(
            tramite: $tramite,
            alumno: $alumno,
            datosActualizados: (array) $validated['datos_solicitud'],
            comentario: $validated['comentario'] ?? null,
        );

        return response()->json([
            'data' => $this->serializar($actualizado),
        ]);
    }

    public function descargarPdf(Request $request, string $publicToken): Response
    {
        /** @var Alumno $alumno */
        $alumno = $request->user()->alumno;

        /** @var TramiteAcademico|null $tramite */
        $tramite = TramiteAcademico::query()
            ->where('public_token', $publicToken)
            ->where('alumno_id', $alumno->id)
            ->with(['tipoTramite', 'alumno', 'carrera', 'planEstudio'])
            ->first();

        abort_if($tramite === null, 404);

        $pdf = $this->tramiteService->obtenerPdfBytes($tramite);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"tramite-{$tramite->codigo_seguimiento}.pdf\"",
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializar(TramiteAcademico $tramite): array
    {
        $estado = $tramite->estado instanceof EstadoTramiteAcademico
            ? $tramite->estado
            : EstadoTramiteAcademico::from((string) $tramite->estado);

        return [
            'id' => $tramite->id,
            'codigo_seguimiento' => $tramite->codigo_seguimiento,
            'public_token' => $tramite->public_token,
            'tipo_tramite' => $tramite->tipoTramite ? [
                'id' => $tramite->tipoTramite->id,
                'codigo' => $tramite->tipoTramite->codigo,
                'nombre' => $tramite->tipoTramite->nombre,
            ] : null,
            'carrera' => $tramite->carrera ? [
                'id' => $tramite->carrera->id,
                'nombre' => $tramite->carrera->nombre,
            ] : null,
            'plan_estudio' => $tramite->planEstudio ? [
                'id' => $tramite->planEstudio->id,
                'nombre' => $tramite->planEstudio->nombre,
            ] : null,
            'estado' => $estado->value,
            'estado_label' => $estado->label(),
            'datos_solicitud' => $tramite->datos_solicitud,
            'observaciones_preceptor' => $tramite->observaciones_preceptor,
            'pago_status' => $tramite->pago_status,
            'checkout_url' => $tramite->checkout_url,
            'monto' => (float) $tramite->monto,
            'tiene_pdf' => $tramite->archivo_respuesta_path !== null
                || in_array($estado, [
                    EstadoTramiteAcademico::Aprobado,
                    EstadoTramiteAcademico::ListoParaRetirar,
                    EstadoTramiteAcademico::Entregado,
                ], true),
            'resuelto_at' => $tramite->resuelto_at?->toIso8601String(),
            'created_at' => $tramite->created_at?->toIso8601String(),
            'eventos' => $tramite->relationLoaded('eventos')
                ? $tramite->eventos->map(fn ($evento): array => [
                    'id' => $evento->id,
                    'estado_anterior' => $evento->estado_anterior instanceof EstadoTramiteAcademico ? $evento->estado_anterior->value : $evento->estado_anterior,
                    'estado_nuevo' => $evento->estado_nuevo instanceof EstadoTramiteAcademico ? $evento->estado_nuevo->value : $evento->estado_nuevo,
                    'comentario' => $evento->comentario,
                    'actor' => $evento->actor?->name,
                    'created_at' => $evento->created_at?->toIso8601String(),
                ])->values()->all()
                : [],
        ];
    }
}
