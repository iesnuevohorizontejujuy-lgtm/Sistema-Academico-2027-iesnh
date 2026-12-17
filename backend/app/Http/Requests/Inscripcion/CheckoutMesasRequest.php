<?php

namespace App\Http\Requests\Inscripcion;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutMesasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->alumno !== null;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'carrera_id' => ['required', 'integer', 'exists:carreras,id'],
            'mesa_examen_ids' => ['required', 'array', 'min:1'],
            'mesa_examen_ids.*' => ['required', 'integer', 'distinct', 'exists:mesas_examenes,id'],
        ];
    }
}
