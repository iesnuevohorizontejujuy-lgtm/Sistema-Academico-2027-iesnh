<?php

namespace App\Notifications;

use App\Enums\EstadoTramiteAcademico;
use App\Models\TramiteAcademico;
use Illuminate\Notifications\Notification;

class EstadoTramiteActualizadoNotification extends Notification
{
    public function __construct(
        private readonly TramiteAcademico $tramite,
        private readonly ?string $comentario = null,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $estado = $this->tramite->estado instanceof EstadoTramiteAcademico
            ? $this->tramite->estado
            : EstadoTramiteAcademico::from((string) $this->tramite->estado);

        $tipoNombre = $this->tramite->tipoTramite?->nombre ?? 'Trámite Académico';

        return [
            'categoria' => 'tramite_academico',
            'tramite_id' => $this->tramite->id,
            'codigo_seguimiento' => $this->tramite->codigo_seguimiento,
            'public_token' => $this->tramite->public_token,
            'tipo_tramite' => $this->tramite->tipoTramite?->codigo,
            'tipo_tramite_nombre' => $tipoNombre,
            'estado' => $estado->value,
            'estado_label' => $estado->label(),
            'observaciones' => $this->comentario ?? $this->tramite->observaciones_preceptor,
            'mensaje' => sprintf(
                'Tu trámite %s (%s) cambió a estado %s.',
                $this->tramite->codigo_seguimiento,
                $tipoNombre,
                $estado->label(),
            ),
        ];
    }
}
