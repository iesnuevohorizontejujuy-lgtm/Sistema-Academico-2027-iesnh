<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inscripcion\CheckoutMesasRequest;
use App\Models\Alumno;
use App\Models\FichaPermisoExamen;
use App\Models\InscripcionMesa;
use App\Services\Inscripcion\CarritoMesasCheckoutService;
use App\Services\Inscripcion\FichaPermisoPdfService;
use App\Services\Inscripcion\InscripcionMesaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class InscripcionMesaController extends Controller
{
    public function __construct(
        private readonly InscripcionMesaService $inscripcionMesaService,
        private readonly CarritoMesasCheckoutService $checkoutService,
        private readonly FichaPermisoPdfService $pdfService,
    ) {}

    public function mesasDisponibles(Request $request): JsonResponse
    {
        /** @var Alumno $alumno */
        $alumno = $request->user()->alumno;
        $carreraId = $request->filled('carrera_id') ? $request->integer('carrera_id') : null;

        return response()->json(
            $this->inscripcionMesaService->mesasDisponibles($alumno, $carreraId),
        );
    }

    public function checkout(CheckoutMesasRequest $request): JsonResponse
    {
        /** @var Alumno $alumno */
        $alumno = $request->user()->alumno;
        $validated = $request->validated();

        $resultado = $this->checkoutService->checkout(
            alumno: $alumno,
            carreraId: (int) $validated['carrera_id'],
            mesaExamenIds: $validated['mesa_examen_ids'],
        );

        return response()->json([
            'status' => $resultado['status'],
            'already_paid' => $resultado['already_paid'],
            'public_token' => $resultado['public_token'],
            'monto' => $resultado['monto'],
            'checkout_url' => $resultado['checkout_url'],
        ], $resultado['already_paid'] ? 200 : 201);
    }

    public function inscripciones(Request $request): JsonResponse
    {
        /** @var Alumno $alumno */
        $alumno = $request->user()->alumno;

        $inscripciones = InscripcionMesa::query()
            ->whereBelongsTo($alumno)
            ->with(['mesaExamen.materia', 'mesaExamen.convocatoria'])
            ->orderByDesc('id')
            ->get();

        $fichas = FichaPermisoExamen::query()
            ->whereBelongsTo($alumno)
            ->with([
                'carrera:id,nombre',
                'convocatoria:id,nombre',
                'items.materia:id,nombre',
                'items.mesaExamen:id,fecha,hora,llamado,aula',
            ])
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'inscripciones' => $inscripciones,
            'fichas' => $fichas,
        ]);
    }

    public function showPermiso(Request $request, string $publicToken): JsonResponse
    {
        /** @var Alumno $alumno */
        $alumno = $request->user()->alumno;

        $ficha = FichaPermisoExamen::query()
            ->where('public_token', $publicToken)
            ->where('alumno_id', $alumno->id)
            ->with(['carrera:id,nombre', 'convocatoria:id,nombre', 'items.materia:id,nombre', 'items.mesaExamen'])
            ->firstOrFail();

        return response()->json([
            'public_token' => $ficha->public_token,
            'status' => $ficha->status,
            'monto' => (float) $ficha->monto,
            'currency_id' => $ficha->currency_id,
            'can_download' => $ficha->status === 'approved',
            'paid_at' => $ficha->paid_at?->toIso8601String(),
            'checkout_url' => $ficha->checkout_url,
            'ficha' => $ficha,
        ]);
    }

    public function descargarComprobante(Request $request, string $publicToken): Response|JsonResponse
    {
        /** @var Alumno $alumno */
        $alumno = $request->user()->alumno;

        $ficha = FichaPermisoExamen::query()
            ->where('public_token', $publicToken)
            ->where('alumno_id', $alumno->id)
            ->firstOrFail();

        if ($ficha->status !== 'approved') {
            return response()->json([
                'message' => 'La ficha permiso solo se puede descargar cuando el pago está aprobado.',
            ], 422);
        }

        $pdfContent = $this->pdfService->render($ficha);

        return response($pdfContent, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"FichaPermiso_{$ficha->dni}_{$ficha->public_token}.pdf\"",
        ]);
    }
}
