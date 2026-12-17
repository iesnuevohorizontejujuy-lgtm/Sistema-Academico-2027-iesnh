<?php

namespace App\Http\Requests\Tramite;

use Illuminate\Foundation\Http\FormRequest;

class SubsanarTramiteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->alumno !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'datos_solicitud' => ['required', 'array'],
            'datos_solicitud.domicilio' => ['nullable', 'string', 'max:255'],
            'datos_solicitud.localidad' => ['nullable', 'string', 'max:150'],
            'datos_solicitud.linea_transporte' => ['nullable', 'string', 'max:120'],
            'datos_solicitud.empresa_transporte' => ['nullable', 'string', 'max:120'],
            'datos_solicitud.tramo' => ['nullable', 'string', 'max:255'],
            'datos_solicitud.destinatario' => ['nullable', 'string', 'max:255'],
            'datos_solicitud.observaciones' => ['nullable', 'string', 'max:1000'],
            'comentario' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
