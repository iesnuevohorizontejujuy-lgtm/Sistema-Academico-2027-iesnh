<?php

namespace App\Actions\Actas;

use App\Enums\ActaVolanteEstado;
use App\Enums\ActaVolanteEstadoNomina;
use App\Models\ActaVolante;
use App\Models\ActaVolanteEvento;
use App\Models\ActaVolanteInscripto;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class EmitirActaVolanteAction
{
    public function __construct(
        private readonly ActaVolanteSelectionHasher $hasher,
    ) {}

    public function handle(ActaVolante $actaVolante, User $actor): ActaVolante
    {
        return DB::transaction(function () use ($actaVolante, $actor): ActaVolante {
            /** @var ActaVolante $acta */
            $acta = ActaVolante::query()
                ->whereKey($actaVolante->id)
                ->with(['inscriptos.fuentes', 'mesaExamen.presidente', 'mesaExamen.vocal1', 'mesaExamen.vocal2'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($acta->estado !== ActaVolanteEstado::Borrador) {
                throw ValidationException::withMessages([
                    'acta' => ['Solo se pueden emitir actas en estado borrador.'],
                ]);
            }

            $incluidos = $acta->inscriptos
                ->filter(static fn (ActaVolanteInscripto $item): bool => $item->estado_nomina === ActaVolanteEstadoNomina::Incluido)
                ->sortBy(static fn (ActaVolanteInscripto $item): array => [
                    $item->orden,
                    mb_strtolower((string) $item->apellido, 'UTF-8'),
                    mb_strtolower((string) $item->nombres, 'UTF-8'),
                ])
                ->values();

            if ($incluidos->isEmpty()) {
                throw ValidationException::withMessages([
                    'acta' => ['El acta volante debe tener al menos un alumno incluido para emitirse.'],
                ]);
            }

            $contentHash = $this->hasher->contentHash($acta, $incluidos);
            $diskName = (string) config('filesystems.actas_disk', 'actas');
            $pdfPath = "{$acta->ciclo_lectivo}/acta-{$acta->uuid}.pdf";

            $fechaExamen = $acta->fecha_examen ?? now();
            $meses = [
                1 => 'enero',
                2 => 'febrero',
                3 => 'marzo',
                4 => 'abril',
                5 => 'mayo',
                6 => 'junio',
                7 => 'julio',
                8 => 'agosto',
                9 => 'septiembre',
                10 => 'octubre',
                11 => 'noviembre',
                12 => 'diciembre',
            ];
            $fecha = $fechaExamen->format('d / m / Y');
            $fechaLarga = sprintf(
                '%d de %s de %d',
                (int) $fechaExamen->format('j'),
                $meses[(int) $fechaExamen->format('n')] ?? $fechaExamen->format('m'),
                (int) $fechaExamen->format('Y'),
            );

            $pdfBinary = Pdf::loadView('pdf.acta-volante', [
                'acta' => $acta,
                'incluidos' => $incluidos,
                'fecha' => $fecha,
                'fechaLarga' => $fechaLarga,
                'emitidoEn' => now()->format('d/m/Y H:i'),
            ])->setPaper('a4', 'portrait')->output();

            Storage::disk($diskName)->put($pdfPath, $pdfBinary);

            $acta->update([
                'active_draft_key' => null,
                'content_hash' => $contentHash,
                'estado' => ActaVolanteEstado::Emitida,
                'pdf_disk' => $diskName,
                'pdf_path' => $pdfPath,
                'pdf_sha256' => hash('sha256', $pdfBinary),
                'pdf_size' => strlen($pdfBinary),
                'emitida_at' => now(),
                'emitida_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            ActaVolanteEvento::query()->create([
                'acta_volante_id' => $acta->id,
                'evento' => 'pdf_emitido',
                'actor_id' => $actor->id,
                'actor_nombre' => $actor->name,
                'metadata' => [
                    'pdf_path' => $pdfPath,
                    'pdf_sha256' => $acta->pdf_sha256,
                    'cantidad_incluidos' => $incluidos->count(),
                ],
                'created_at' => now(),
            ]);

            return $acta->fresh(['inscriptos', 'eventos']);
        });
    }
}
