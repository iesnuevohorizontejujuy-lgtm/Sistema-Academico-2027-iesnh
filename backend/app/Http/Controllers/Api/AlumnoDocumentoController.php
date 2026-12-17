<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoDocumentoAlumno;
use App\Enums\TipoDocumentoAlumno;
use App\Http\Controllers\Controller;
use App\Http\Requests\Alumno\SubirDocumentoAlumnoRequest;
use App\Models\Alumno;
use App\Models\AlumnoDocumento;
use App\Services\Alumno\AlumnoDocumentoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AlumnoDocumentoController extends Controller
{
    public function __construct(
        private readonly AlumnoDocumentoService $documentoService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        /** @var Alumno $alumno */
        $alumno = $request->user()->alumno;

        $documentos = $alumno->documentos()
            ->with(['media', 'verificadoPor:id,name'])
            ->orderBy('id')
            ->get();

        $alumno->setRelation('documentos', $documentos);

        return response()->json([
            'legajo_completo' => $alumno->legajoCompleto(),
            'data' => $documentos->map(fn (AlumnoDocumento $doc): array => $this->serializar($doc))->values()->all(),
        ]);
    }

    public function store(SubirDocumentoAlumnoRequest $request): JsonResponse
    {
        /** @var Alumno $alumno */
        $alumno = $request->user()->alumno;
        $tipo = TipoDocumentoAlumno::from((string) $request->validated('tipo_documento'));

        $documento = $this->documentoService->subirDigital(
            alumno: $alumno,
            tipoDocumento: $tipo,
            archivo: $request->file('archivo'),
        );

        return response()->json([
            'data' => $this->serializar($documento),
        ], 201);
    }

    public function download(Request $request, int $documentoId): BinaryFileResponse
    {
        /** @var Alumno $alumno */
        $alumno = $request->user()->alumno;

        /** @var AlumnoDocumento|null $documento */
        $documento = AlumnoDocumento::query()
            ->whereKey($documentoId)
            ->where('alumno_id', $alumno->id)
            ->with('media')
            ->first();

        abort_if($documento === null, 404);

        $media = $documento->getFirstMedia('archivo_documento');

        abort_if($media === null, 404);

        return response()->download($media->getPath(), $media->file_name);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializar(AlumnoDocumento $documento): array
    {
        $media = $documento->getFirstMedia('archivo_documento');
        $tipo = $documento->tipo_documento instanceof TipoDocumentoAlumno
            ? $documento->tipo_documento
            : TipoDocumentoAlumno::from((string) $documento->tipo_documento);
        $estado = $documento->estado instanceof EstadoDocumentoAlumno
            ? $documento->estado
            : EstadoDocumentoAlumno::from((string) $documento->estado);

        return [
            'id' => $documento->id,
            'tipo_documento' => $tipo->value,
            'tipo_documento_label' => $tipo->label(),
            'estado' => $estado->value,
            'estado_label' => $estado->label(),
            'presentado_fisico' => (bool) $documento->presentado_fisico,
            'observaciones' => $documento->observaciones,
            'tiene_archivo' => $media !== null,
            'archivo_nombre' => $media?->file_name,
            'verificado_por' => $documento->verificadoPor?->name,
            'verificado_at' => $documento->verificado_at?->toIso8601String(),
        ];
    }
}
