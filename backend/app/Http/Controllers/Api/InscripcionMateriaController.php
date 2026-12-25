<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inscripcion\CheckoutMateriasRequest;
use App\Models\Alumno;
use App\Models\Cursada;
use App\Models\OrdenInscripcionMateria;
use App\Services\Inscripcion\CarritoMateriasCheckoutService;
use App\Services\Inscripcion\ComprobanteInscripcionMateriaPdfService;
use App\Services\Inscripcion\InscripcionMateriaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class InscripcionMateriaController extends Controller
{
    public function __construct(
        private readonly InscripcionMateriaService $inscripcionMateriaService,
        private readonly CarritoMateriasCheckoutService $checkoutService,
        private readonly ComprobanteInscripcionMateriaPdfService $pdfService,
    ) {}

    public function materiasDisponibles(Request $request): JsonResponse
    {
        /** @var Alumno $alumno */
        $alumno = $request->user()->alumno;
        $carreraId = $request->filled('carrera_id') ? $request->integer('carrera_id') : null;

        return response()->json(
            $this->inscripcionMateriaService->materiasDisponibles($alumno, $carreraId),
        );
    }

    public function index(Request $request): JsonResponse
    {
        /** @var Alumno $alumno */
        $alumno = $request->user()->alumno;
        $carreraId = $request->filled('carrera_id') ? $request->integer('carrera_id') : null;

        $cursadas = Cursada::query()
            ->whereBelongsTo($alumno)
            ->when($carreraId !== null, function ($query) use ($carreraId): void {
                $query->whereHas('clase.curso', fn ($q) => $q->where('carrera_id', $carreraId));
            })
            ->with(['clase.materia', 'clase.curso.modulo'])
            ->orderByDesc('ciclo_lectivo')
            ->orderByDesc('id')
            ->get();

        $ordenes = OrdenInscripcionMateria::query()
            ->whereBelongsTo($alumno)
            ->when($carreraId !== null, fn ($query) => $query->where('carrera_id', $carreraId))
            ->with(['carrera:id,nombre', 'periodoInscripcion:id,nombre,ciclo_lectivo', 'items.materia:id,nombre,anio'])
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'cursadas' => $cursadas,
            'ordenes' => $ordenes,
        ]);
    }

    public function checkout(CheckoutMateriasRequest $request): JsonResponse
    {
        /** @var Alumno $alumno */
        $alumno = $request->user()->alumno;
        $validated = $request->validated();

        $resultado = $this->checkoutService->checkout(
            alumno: $alumno,
            carreraId: (int) $validated['carrera_id'],
            items: $validated['items'],
        );

        $statusCode = $resultado['already_paid'] ? 200 : 201;

        return response()->json([
            'status' => $resultado['status'],
            'already_paid' => $resultado['already_paid'],
            'exenta_pago' => $resultado['exenta_pago'],
            'public_token' => $resultado['public_token'],
            'monto' => $resultado['monto'],
            'checkout_url' => $resultado['checkout_url'],
            'choques_horarios' => $resultado['choques_horarios'],
        ], $statusCode);
    }

    public function showOrden(Request $request, string $publicToken): JsonResponse
    {
        /** @var Alumno $alumno */
        $alumno = $request->user()->alumno;

        $orden = OrdenInscripcionMateria::query()
            ->where('public_token', $publicToken)
            ->where('alumno_id', $alumno->id)
            ->with(['carrera:id,nombre', 'periodoInscripcion:id,nombre,ciclo_lectivo', 'items.materia:id,nombre,anio', 'items.clase.curso'])
            ->firstOrFail();

        return response()->json([
            'public_token' => $orden->public_token,
            'status' => $orden->status,
            'exenta_pago' => $orden->exenta_pago,
            'origen_exencion' => $orden->origen_exencion,
            'monto' => (float) $orden->monto,
            'currency_id' => $orden->currency_id,
            'can_download' => $orden->status === 'approved',
            'paid_at' => $orden->paid_at?->toIso8601String(),
            'checkout_url' => $orden->checkout_url,
            'orden' => $orden,
        ]);
    }

    public function descargarComprobante(Request $request, string $publicToken): Response|JsonResponse
    {
        /** @var Alumno $alumno */
        $alumno = $request->user()->alumno;

        $orden = OrdenInscripcionMateria::query()
            ->where('public_token', $publicToken)
            ->where('alumno_id', $alumno->id)
            ->firstOrFail();

        if ($orden->status !== 'approved') {
            return response()->json([
                'message' => 'El comprobante solo está disponible cuando la orden se encuentra aprobada.',
            ], 422);
        }

        $pdfContent = $this->pdfService->render($orden);

        return response($pdfContent, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"FichaInscripcionMaterias_{$alumno->dni}_{$orden->public_token}.pdf\"",
        ]);
    }
}
