<?php

namespace App\Notifications;

use App\Enums\EstadoDocumentoAlumno;
use App\Models\AlumnoDocumento;
use Illuminate\Notifications\Notification;

class DocumentoAlumnoActualizadoNotification extends Notification
{
    public function __construct(
        private readonly AlumnoDocumento $documento,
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
        $estado = $this->documento->estado instanceof EstadoDocumentoAlumno
            ? $this->documento->estado
            : EstadoDocumentoAlumno::from((string) $this->documento->estado);

        return [
            'categoria' => 'documento_alumno',
            'documento_id' => $this->documento->id,
            'tipo_documento' => $this->documento->tipo_documento->value,
            'tipo_documento_label' => $this->documento->tipo_documento->label(),
            'estado' => $estado->value,
            'estado_label' => $estado->label(),
            'presentado_fisico' => $this->documento->presentado_fisico,
            'observaciones' => $this->documento->observaciones,
            'mensaje' => sprintf(
                'Tu documento "%s" pasó a estado %s.',
                $this->documento->tipo_documento->label(),
                $estado->label(),
            ),
        ];
    }
}
