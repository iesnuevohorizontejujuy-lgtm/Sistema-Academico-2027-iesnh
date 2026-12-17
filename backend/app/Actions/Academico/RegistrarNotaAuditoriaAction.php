<?php

namespace App\Actions\Academico;

use App\Models\NotaAuditoria;

class RegistrarNotaAuditoriaAction
{
    public function handle(
        int $alumnoId,
        int $materiaId,
        string $origen,
        ?int $referenciaId,
        ?string $condicionAnterior,
        ?float $notaAnterior,
        ?string $condicionNueva,
        ?float $notaNueva,
        ?string $libro = null,
        ?string $folio = null,
        ?int $actorId = null,
        ?string $motivo = null,
        ?string $ip = null,
    ): NotaAuditoria {
        return NotaAuditoria::query()->create([
            'alumno_id' => $alumnoId,
            'materia_id' => $materiaId,
            'origen' => $origen,
            'referencia_id' => $referenciaId,
            'condicion_anterior' => $condicionAnterior,
            'nota_anterior' => $notaAnterior,
            'condicion_nueva' => $condicionNueva,
            'nota_nueva' => $notaNueva,
            'libro' => $libro,
            'folio' => $folio,
            'actor_id' => $actorId,
            'motivo' => $motivo,
            'ip' => $ip,
            'created_at' => now(),
        ]);
    }
}
