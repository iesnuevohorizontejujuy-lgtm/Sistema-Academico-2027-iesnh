<?php

namespace App\Http\Requests\Inscripcion;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutMateriasRequest extends FormRequest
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
            'items' => ['required', 'array', 'min:1'],
            'items.*.materia_id' => ['required', 'integer', 'distinct', 'exists:materias,id'],
            'items.*.clase_id' => ['required', 'integer', 'exists:clases,id'],
        ];
    }
}
