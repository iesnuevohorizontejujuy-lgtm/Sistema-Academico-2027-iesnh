<?php

namespace App\Http\Requests\Docente;

use Illuminate\Foundation\Http\FormRequest;

class GuardarNotaMesaDocenteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->docente !== null;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'inscripcion_mesa_id' => ['required', 'integer', 'exists:inscripciones_mesa,id'],
            'estado' => ['nullable', 'string', 'in:inscripto,aprobado,aplazado,ausente', 'required_without:nota'],
            'nota' => ['nullable', 'numeric', 'min:1', 'max:10', 'required_without:estado'],
            'libro' => ['nullable', 'string', 'max:50'],
            'folio' => ['nullable', 'string', 'max:50'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
